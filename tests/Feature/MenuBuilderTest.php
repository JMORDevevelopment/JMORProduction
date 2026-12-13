<?php

use App\Filament\Admin\Pages\MenuBuilder;
use App\Models\Admin;
use App\Models\Menu;
use App\Models\MenuGroup;
use Filament\Facades\Filament;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    Role::findOrCreate('super_admin', 'admin');

    $this->admin = Admin::create([
        'firstname' => 'MenuBuilder',
        'lastname' => 'Admin',
        'email' => 'menu-builder@test.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'role' => 1,
        'image' => '',
        'last_login' => now(),
        'date_register' => now(),
    ]);

    $this->admin->forceFill([
        'two_factor_secret' => encrypt('test-two-factor-secret'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $this->admin->setTwoFactorChallengePassed();

    $this->actingAs($this->admin, 'admin');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->group = MenuGroup::create(['title' => 'Main Menu']);
});

function menuItem(array $attributes = []): Menu
{
    $attributes = array_merge([
        'parent_id' => 0,
        'title' => 'Item',
        'url' => '/item',
        'position' => 0,
        'menu_type' => '',
        'page_id' => 0,
    ], $attributes);

    if (! isset($attributes['group_id'])) {
        $attributes['group_id'] = test()->group->id;
    }

    return Menu::forceCreate($attributes);
}

function positionOf(Menu $item): int
{
    return (int) $item->refresh()->position;
}

/**
 * @return array<int, int>
 */
function siblingPositions(int $parentId): array
{
    return Menu::where('parent_id', $parentId)
        ->where('group_id', test()->group->id)
        ->orderBy('position')
        ->pluck('position')
        ->map(fn ($position): int => (int) $position)
        ->all();
}

/**
 * @return array<int, int>
 */
function siblingIds(int $parentId): array
{
    return Menu::where('parent_id', $parentId)
        ->where('group_id', test()->group->id)
        ->orderBy('position')
        ->orderBy('id')
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();
}

test('menu builder page renders for the main menu group by default', function () {
    $item = menuItem(['title' => 'Visible Item']);

    $this->get('/admin/menu-builder')
        ->assertSuccessful()
        ->assertSee('Main Menu menu items')
        ->assertSee('Visible Item');
});

test('menu builder defaults to Main Menu when it exists', function () {
    Livewire::test(MenuBuilder::class)
        ->assertSet('group_id', $this->group->id)
        ->assertSee('Main Menu menu items');
});

test('menu builder shows the empty state for an empty group', function () {
    $empty = MenuGroup::create(['title' => 'Empty Menu']);

    Livewire::test(MenuBuilder::class)
        ->set('group_id', $empty->id)
        ->assertSee('Empty Menu menu items')
        ->assertSee('Add the first item');
});

test('menu builder lists items nested by parent', function () {
    $parent = menuItem(['title' => 'Parent Item', 'position' => 0]);
    menuItem(['title' => 'Child Item', 'parent_id' => $parent->id, 'position' => 0]);

    Livewire::test(MenuBuilder::class)
        ->assertSee('Parent Item')
        ->assertSee('Child Item');
});

test('create top level action adds an item to the selected group', function () {
    Livewire::test(MenuBuilder::class)
        ->callAction('createTopLevel', [
            'title' => 'Builder Top Level',
            'url' => '/builder-top',
            'menu_type' => '',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('menu', [
        'title' => 'Builder Top Level',
        'group_id' => $this->group->id,
        'parent_id' => 0,
    ]);
});

test('add child action adds an item under its parent with the parent group', function () {
    $parent = menuItem(['title' => 'Parent']);

    Livewire::test(MenuBuilder::class)
        ->callAction('addChild', [
            'title' => 'Builder Child',
            'url' => '/builder-child',
            'menu_type' => '',
        ], ['recordId' => $parent->id])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('menu', [
        'title' => 'Builder Child',
        'parent_id' => $parent->id,
        'group_id' => $parent->group_id,
    ]);
});

test('add child at maximum depth is rejected', function () {
    $root = menuItem(['title' => 'Root']);
    $level1 = menuItem(['title' => 'Level 1', 'parent_id' => $root->id]);
    $level2 = menuItem(['title' => 'Level 2', 'parent_id' => $level1->id]);

    try {
        Livewire::test(MenuBuilder::class)
            ->callAction('addChild', [
                'title' => 'Too Deep',
                'url' => '/too-deep',
                'menu_type' => '',
            ], ['recordId' => $level2->id]);
    } catch (Throwable) {
        // abort(422) surfaces as an exception in tests; rejection is the point.
    }

    $this->assertDatabaseMissing('menu', ['title' => 'Too Deep']);
});

test('edit item action updates title and url', function () {
    $item = menuItem(['title' => 'Before', 'url' => '/before']);

    Livewire::test(MenuBuilder::class)
        ->callAction('editItem', [
            'title' => 'After',
            'url' => '/after',
            'menu_type' => '',
        ], ['recordId' => $item->id])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('menu', ['id' => $item->id, 'title' => 'After', 'url' => '/after']);
});

test('delete item action removes the item and leaves children behind', function () {
    $parent = menuItem(['title' => 'Delete Me']);
    $child = menuItem(['title' => 'Surviving Child', 'parent_id' => $parent->id]);

    Livewire::test(MenuBuilder::class)
        ->callAction('deleteItem', [], ['recordId' => $parent->id])
        ->assertHasNoActionErrors();

    $this->assertDatabaseMissing('menu', ['id' => $parent->id]);
    $this->assertDatabaseHas('menu', ['id' => $child->id]);
});

test('moveItem reorders siblings', function () {
    $first = menuItem(['title' => 'First', 'position' => 0]);
    $second = menuItem(['title' => 'Second', 'position' => 1]);
    $third = menuItem(['title' => 'Third', 'position' => 2]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $third->id, 0, 0);

    expect(positionOf($third))->toBe(0)
        ->and(positionOf($first))->toBe(1)
        ->and(positionOf($second))->toBe(2);
});

test('moveItem reparents an item to top level and closes the old gap', function () {
    $parent = menuItem(['title' => 'Parent', 'position' => 0]);
    $childA = menuItem(['title' => 'Child A', 'parent_id' => $parent->id, 'position' => 0]);
    $childB = menuItem(['title' => 'Child B', 'parent_id' => $parent->id, 'position' => 1]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $childA->id, 0, 1);

    expect((int) $childA->refresh()->parent_id)->toBe(0)
        ->and(positionOf($childA))->toBe(1)
        ->and(positionOf($childB))->toBe(0)
        ->and(positionOf($parent))->toBe(0);
});

test('moveItem rejects moving an item into its own descendant', function () {
    $parent = menuItem(['title' => 'Parent']);
    $child = menuItem(['title' => 'Child', 'parent_id' => $parent->id]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $parent->id, $child->id, 0);

    expect((int) $parent->refresh()->parent_id)->toBe(0)
        ->and((int) $child->refresh()->parent_id)->toBe((int) $parent->id);
});

test('moveItem rejects exceeding the maximum depth including subtree height', function () {
    $root = menuItem(['title' => 'Root']);
    $level1 = menuItem(['title' => 'Level 1', 'parent_id' => $root->id]);
    $level2 = menuItem(['title' => 'Level 2', 'parent_id' => $level1->id]);
    $other = menuItem(['title' => 'Other Root', 'parent_id' => 0]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $other->id, $level2->id, 0);

    expect((int) $other->refresh()->parent_id)->toBe(0);
});

test('moveItem rejects items outside the selected group', function () {
    $otherGroup = MenuGroup::create(['title' => 'Footer Menu']);
    $foreign = menuItem(['title' => 'Foreign', 'group_id' => $otherGroup->id]);
    $local = menuItem(['title' => 'Local']);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $local->id, $foreign->id, 0)
        ->assertNotified('Could not move the item');

    expect((int) $local->refresh()->parent_id)->toBe(0);
});

test('moveItem moves a child out to the top level at the requested position', function (int $position) {
    $topA = menuItem(['title' => 'Top A', 'position' => 0]);
    $parent = menuItem(['title' => 'Parent', 'position' => 1]);
    $topB = menuItem(['title' => 'Top B', 'position' => 2]);
    menuItem(['title' => 'Child A', 'parent_id' => $parent->id, 'position' => 0]);
    $moved = menuItem(['title' => 'Child B', 'parent_id' => $parent->id, 'position' => 1]);
    menuItem(['title' => 'Child C', 'parent_id' => $parent->id, 'position' => 2]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $moved->id, 0, $position)
        ->assertNotified('Menu updated');

    $expected = [$topA->id, $parent->id, $topB->id];
    $expected = array_values(array_merge(
        array_slice($expected, 0, $position),
        [(int) $moved->id],
        array_slice($expected, $position),
    ));

    expect((int) $moved->refresh()->parent_id)->toBe(0)
        ->and(siblingIds(0))->toBe($expected)
        ->and(siblingPositions(0))->toBe([0, 1, 2, 3])
        ->and(siblingPositions($parent->id))->toBe([0, 1]);
})->with([0, 1, 3]);

test('moveItem makes a top level item a child of another item', function () {
    $parent = menuItem(['title' => 'Parent', 'position' => 0]);
    $child = menuItem(['title' => 'Existing Child', 'parent_id' => $parent->id, 'position' => 0]);
    $moving = menuItem(['title' => 'Moving', 'position' => 1]);
    $other = menuItem(['title' => 'Other', 'position' => 2]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $moving->id, $parent->id, 0);

    expect((int) $moving->refresh()->parent_id)->toBe($parent->id)
        ->and(siblingIds($parent->id))->toBe([(int) $moving->id, (int) $child->id])
        ->and(siblingPositions($parent->id))->toBe([0, 1])
        ->and(siblingIds(0))->toBe([(int) $parent->id, (int) $other->id])
        ->and(siblingPositions(0))->toBe([0, 1]);
});

test('moveItem moves a child under a different parent', function () {
    $oldParent = menuItem(['title' => 'Old Parent', 'position' => 0]);
    $newParent = menuItem(['title' => 'New Parent', 'position' => 1]);
    $newSibling = menuItem(['title' => 'New Sibling', 'parent_id' => $newParent->id, 'position' => 0]);
    $moved = menuItem(['title' => 'Moved Child', 'parent_id' => $oldParent->id, 'position' => 0]);
    $stays = menuItem(['title' => 'Stays Child', 'parent_id' => $oldParent->id, 'position' => 1]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $moved->id, $newParent->id, 1);

    expect((int) $moved->refresh()->parent_id)->toBe($newParent->id)
        ->and(siblingIds($newParent->id))->toBe([(int) $newSibling->id, (int) $moved->id])
        ->and(siblingPositions($newParent->id))->toBe([0, 1])
        ->and(siblingIds($oldParent->id))->toBe([(int) $stays->id])
        ->and(siblingPositions($oldParent->id))->toBe([0]);
});

test('moveItem moves a parent with its whole subtree and renumbers both lists', function () {
    $grandParent = menuItem(['title' => 'Grand Parent', 'position' => 0]);
    $moving = menuItem(['title' => 'Moving Parent', 'parent_id' => $grandParent->id, 'position' => 0]);
    $child = menuItem(['title' => 'Child', 'parent_id' => $moving->id, 'position' => 0]);
    $leftBehind = menuItem(['title' => 'Left Behind', 'parent_id' => $grandParent->id, 'position' => 1]);
    $newParent = menuItem(['title' => 'New Parent', 'position' => 1]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $moving->id, $newParent->id, 0);

    expect((int) $moving->refresh()->parent_id)->toBe((int) $newParent->id)
        ->and((int) $child->refresh()->parent_id)->toBe((int) $moving->id)
        ->and(siblingPositions($newParent->id))->toBe([0])
        ->and(siblingIds($grandParent->id))->toBe([(int) $leftBehind->id])
        ->and(siblingPositions($grandParent->id))->toBe([0]);
});

test('moveItem reports the reason when a cycle is rejected', function () {
    $parent = menuItem(['title' => 'Parent']);
    $child = menuItem(['title' => 'Child', 'parent_id' => $parent->id]);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $parent->id, $child->id, 0)
        ->assertNotified('Could not move the item');

    expect((int) $parent->refresh()->parent_id)->toBe(0)
        ->and((int) $child->refresh()->parent_id)->toBe((int) $parent->id);
});

test('moveItem reports the reason when the maximum depth is exceeded', function () {
    $root = menuItem(['title' => 'Root']);
    $level1 = menuItem(['title' => 'Level 1', 'parent_id' => $root->id]);
    $level2 = menuItem(['title' => 'Level 2', 'parent_id' => $level1->id]);
    $other = menuItem(['title' => 'Other Root']);

    Livewire::test(MenuBuilder::class)
        ->call('moveItem', $other->id, $level2->id, 0)
        ->assertNotified('Could not move the item');

    expect((int) $other->refresh()->parent_id)->toBe(0);
});

test('moveItem is rejected without the update permission', function () {
    $parent = menuItem(['title' => 'Parent']);
    $child = menuItem(['title' => 'Child', 'parent_id' => $parent->id]);

    $limited = Admin::create([
        'firstname' => 'Limited',
        'lastname' => 'Admin',
        'email' => 'limited-menu-builder@test.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'role' => 2,
        'image' => '',
        'auth_mode' => 'password',
        'last_login' => now(),
        'date_register' => now(),
    ]);

    // The page can be opened (viewAny) but the move needs update:Menu.
    $viewerRole = Role::findOrCreate('menu-viewer', 'admin');
    $viewerRole->givePermissionTo(Permission::findOrCreate('ViewAny:Menu', 'admin'));
    $limited->assignRole($viewerRole);

    Livewire::actingAs($limited, 'admin');

    // Livewire's test broker turns the 403 into a response instead of an
    // exception, so the proof is that nothing was saved.
    Livewire::test(MenuBuilder::class)->call('moveItem', $child->id, 0, 0);

    expect((int) $child->refresh()->parent_id)->toBe((int) $parent->id)
        ->and(siblingPositions($parent->id))->toBe([0]);
});
