<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\Menu;
use App\Models\MenuGroup;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Visual editor for one menu group's items.
 *
 * Edits the same `menu` rows the {@see MenuResource} resource manages and the
 * public header reads via {@see Menu::navigationTree()}; nothing here changes
 * how the site renders its menu. The public tree supports three levels
 * (desktop megamenu renders grandchildren as plain links), so the builder
 * caps nesting at depth 2 and validates that server-side on every move.
 * There is no menu cache, observer or activity log to maintain.
 */
class MenuBuilder extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationLabel = 'Menu Builder';

    protected static string|\UnitEnum|null $navigationGroup = 'CMS';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'menu-builder';

    protected static ?string $title = 'Menu Builder';

    protected string $view = 'filament.admin.pages.menu-builder';

    /** Deepest level the public header renders (0 = top level). */
    protected const MAX_DEPTH = 2;

    public ?int $group_id = null;

    public static function canAccess(): bool
    {
        return auth()->guard('admin')->user()?->can('ViewAny:Menu') ?? false;
    }

    public function mount(): void
    {
        Gate::authorize('viewAny:Menu');

        $mainMenu = MenuGroup::where('title', 'Main Menu')->value('id');

        $this->group_id ??= $mainMenu ? (int) $mainMenu : MenuGroup::value('id');
    }

    public function updatedGroupId(mixed $value): void
    {
        $this->group_id = $value !== null && $value !== '' ? (int) $value : null;
    }

    /**
     * Header actions double as the page's generic row actions: the tree
     * mounts them with `recordId` arguments (see the Blade partial).
     */
    public function getHeaderActions(): array
    {
        return [
            Action::make('createTopLevel')
                ->label('Add New')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->authorize('create:Menu')
                ->modalHeading('Add menu item')
                ->fillForm(fn (): array => [
                    'group_id' => $this->group_id,
                    'parent_id' => 0,
                ])
                ->schema(fn (): array => $this->menuItemSchema())
                ->action(function (array $data): void {
                    $this->storeMenuItem($data, 0);
                }),

            Action::make('addChild')
                ->label('Add child item')
                ->icon('heroicon-o-plus')
                ->color('success')
                ->authorize('create:Menu')
                ->modalHeading('Add child item')
                ->fillForm(fn (array $arguments): array => [
                    'group_id' => isset($arguments['recordId'])
                        ? Menu::find((int) $arguments['recordId'])?->group_id
                        : $this->group_id,
                    'parent_id' => (int) ($arguments['recordId'] ?? 0),
                ])
                ->schema(fn (): array => $this->menuItemSchema())
                ->action(function (array $data, array $arguments): void {
                    $parentId = (int) ($arguments['recordId'] ?? 0);

                    if ($parentId === 0) {
                        $this->storeMenuItem($data, 0, (int) ($this->group_id ?? 0));

                        return;
                    }

                    $parent = Menu::findOrFail($parentId);

                    $this->storeMenuItem($data, (int) $parent->id, (int) $parent->group_id);
                }),

            Action::make('editItem')
                ->label('Edit item')
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->authorize('update:Menu')
                ->modalHeading('Edit menu item')
                ->fillForm(function (array $arguments): array {
                    $menu = Menu::find((int) ($arguments['recordId'] ?? 0));

                    return [
                        'title' => $menu?->title ?? '',
                        'url' => $menu?->url ?? '',
                        'menu_type' => $menu?->menu_type ?? '',
                        'group_id' => $menu?->group_id,
                        'parent_id' => $menu?->parent_id,
                    ];
                })
                ->schema(fn (): array => $this->menuItemSchema())
                ->action(function (array $data, array $arguments): void {
                    $menu = Menu::findOrFail((int) ($arguments['recordId'] ?? 0));

                    Gate::authorize('update', $menu);

                    $menu->update([
                        'title' => $data['title'],
                        'url' => $data['url'] ?? '',
                        'menu_type' => $data['menu_type'] ?? '',
                    ]);
                }),

            Action::make('deleteItem')
                ->label('Delete item')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->authorize('delete:Menu')
                ->requiresConfirmation()
                ->modalHeading('Delete menu item')
                ->modalDescription('Are you sure you want to delete this menu item? Its child items will stay in the menu and become top-level items.')
                ->successNotificationTitle('Menu item deleted')
                ->action(function (array $arguments): void {
                    $menu = Menu::findOrFail((int) ($arguments['recordId'] ?? 0));

                    Gate::authorize('delete', $menu);

                    $menu->delete();
                }),
        ];
    }

    /**
     * Move an item to a new parent and position, called once per drop.
     *
     * One transaction approves the move (same group, no cycle, depth limit)
     * and rewrites the sibling `position` values of both the old and the new
     * parent through the model, so any observers stay in the loop. A rejected
     * move changes nothing, logs the reason and shows it to the admin.
     *
     * @return bool true when the move was saved, false when it was rejected
     */
    public function moveItem(int $itemId, int $newParentId, int $newPosition): bool
    {
        Gate::authorize('update:Menu');

        try {
            DB::transaction(function () use ($itemId, $newParentId, $newPosition): void {
                $this->applyMove($itemId, $newParentId, $newPosition);
            });
        } catch (DomainException $exception) {
            Log::warning('Menu item move rejected', [
                'item_id' => $itemId,
                'new_parent_id' => $newParentId,
                'new_position' => $newPosition,
                'group_id' => $this->group_id,
                'admin_id' => auth()->guard('admin')->id(),
                'reason' => $exception->getMessage(),
            ]);

            $this->notifyError($exception->getMessage());

            return false;
        }

        Notification::make()
            ->title('Menu updated')
            ->success()
            ->send();

        return true;
    }

    /**
     * Validate and persist one move inside the caller's transaction.
     *
     * @throws DomainException when the move is not allowed
     */
    protected function applyMove(int $itemId, int $newParentId, int $newPosition): void
    {
        $item = Menu::findOrFail($itemId);
        $groupId = (int) ($this->group_id ?? $item->group_id);

        if ((int) $item->group_id !== $groupId) {
            throw new DomainException('This item does not belong to the selected menu group.');
        }

        if ($newParentId !== 0) {
            $parent = Menu::find($newParentId);

            if ($parent === null || (int) $parent->group_id !== $groupId) {
                throw new DomainException('The target item does not belong to the selected menu group.');
            }

            if ($this->isOwnDescendant($item, $parent)) {
                throw new DomainException('An item cannot be moved into itself or its own children.');
            }

            if ($this->depthOf($parent) + 1 + $this->subtreeHeight($item) > self::MAX_DEPTH) {
                throw new DomainException('Maximum depth reached: the public menu shows three levels only.');
            }
        }

        $oldParentId = (int) $item->parent_id;

        // Close the gap left in the old sibling list.
        if ($oldParentId !== $newParentId) {
            $this->renumberSiblings($oldParentId, $groupId, excludingId: (int) $item->id);
        }

        // Splice the moved item into its new sibling list, then renumber that
        // list from zero so it has no gaps and no duplicate positions.
        $siblings = Menu::where('parent_id', $newParentId)
            ->where('group_id', $groupId)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->reject(fn (Menu $sibling): bool => $sibling->id === $item->id)
            ->values();

        $insertAt = max(0, min($newPosition, $siblings->count()));
        $siblings->splice($insertAt, 0, [$item]);

        foreach ($siblings as $index => $sibling) {
            $sibling->position = $index;
            $sibling->parent_id = $newParentId;
            $sibling->save();
        }
    }

    protected function getViewData(): array
    {
        $groupId = (int) ($this->group_id ?? 0);
        $group = $groupId > 0 ? MenuGroup::find($groupId) : null;

        return [
            'menuGroups' => MenuGroup::orderBy('title')->get(),
            'group' => $group,
            'groupName' => $group?->title ?? 'Menu',
            'tree' => $group ? $this->buildTree($groupId) : collect(),
            'canCreate' => auth()->guard('admin')->user()?->can('Create:Menu') ?? false,
            'canUpdate' => auth()->guard('admin')->user()?->can('Update:Menu') ?? false,
            'canDelete' => auth()->guard('admin')->user()?->can('Delete:Menu') ?? false,
            'maxDepth' => self::MAX_DEPTH,
        ];
    }

    /**
     * One query for the whole group, keyed by parent for the tree.
     *
     * @return Collection<int, array{item: Menu, children: Collection}>
     */
    protected function buildTree(int $groupId): Collection
    {
        $items = Menu::where('group_id', $groupId)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Menu $item): int => (int) $item->parent_id);

        $build = function (int $parentId) use ($items, &$build): Collection {
            return ($items->get($parentId) ?? collect())
                ->map(fn (Menu $item): array => [
                    'item' => $item,
                    'children' => $build((int) $item->id),
                ]);
        };

        return $build(0);
    }

    protected function storeMenuItem(array $data, int $parentId, ?int $groupId = null): Menu
    {
        $resolvedGroupId = $groupId
            ?? (isset($data['group_id']) && $data['group_id'] !== '' ? (int) $data['group_id'] : null)
            ?? (int) ($this->group_id ?? 0);

        $parent = $parentId > 0 ? Menu::findOrFail($parentId) : null;

        if ($parent !== null) {
            // Trust the parent's group, never the posted value.
            $resolvedGroupId = (int) $parent->group_id;

            if ($this->depthOf($parent) + 1 > self::MAX_DEPTH) {
                $this->notifyError('The public menu supports three levels, so this item cannot have children.');

                abort(422, 'Maximum menu depth exceeded.');
            }
        }

        $menu = new Menu;
        $menu->forceFill([
            'title' => $data['title'],
            'url' => $data['url'] ?? '',
            'menu_type' => $data['menu_type'] ?? '',
            'parent_id' => $parentId,
            'group_id' => $resolvedGroupId,
            'page_id' => 0,
            'position' => (int) (Menu::where('parent_id', $parentId)
                ->where('group_id', $resolvedGroupId)
                ->max('position') ?? -1) + 1,
        ]);
        $menu->save();

        return $menu;
    }

    /**
     * @return array<int, Component>
     */
    protected function menuItemSchema(): array
    {
        return [
            TextInput::make('title')
                ->label('Title')
                ->required()
                ->maxLength(255),
            TextInput::make('url')
                ->label('URL')
                ->nullable()
                ->maxLength(255)
                ->helperText('A site path such as about-us, or a full URL. Leave blank for grouping items.'),
            Select::make('menu_type')
                ->label('Menu Type')
                ->options([
                    '' => 'None',
                    'Pages' => 'Pages',
                    'Jmor shows' => 'Jmor Shows',
                    'Packages' => 'Packages',
                ])
                ->default(''),
            Hidden::make('group_id'),
            Hidden::make('parent_id'),
        ];
    }

    protected function depthOf(Menu $item): int
    {
        $depth = 0;
        $current = $item;

        while ((int) $current->parent_id !== 0 && $depth < 10) {
            $current = $current->parent;

            if ($current === null) {
                break;
            }

            $depth++;
        }

        return $depth;
    }

    protected function subtreeHeight(Menu $item): int
    {
        $children = $item->children()->get();

        if ($children->isEmpty()) {
            return 0;
        }

        return 1 + $children->max(fn (Menu $child): int => $this->subtreeHeight($child));
    }

    protected function isOwnDescendant(Menu $item, Menu $candidateParent): bool
    {
        if ((int) $candidateParent->id === (int) $item->id) {
            return true;
        }

        $current = $candidateParent;

        while ((int) $current->parent_id !== 0) {
            if ((int) $current->parent_id === (int) $item->id) {
                return true;
            }

            $current = $current->parent;

            if ($current === null) {
                return false;
            }
        }

        return false;
    }

    protected function renumberSiblings(int $parentId, int $groupId, ?int $excludingId = null): void
    {
        Menu::where('parent_id', $parentId)
            ->where('group_id', $groupId)
            ->when($excludingId !== null, fn ($query) => $query->where('id', '!=', $excludingId))
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->each(function (Menu $sibling, int $index): void {
                $sibling->position = $index;
                $sibling->save();
            });
    }

    protected function notifyError(string $message): void
    {
        Notification::make()
            ->title('Could not move the item')
            ->body($message)
            ->danger()
            ->send();
    }
}
