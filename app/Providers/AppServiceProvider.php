<?php

namespace App\Providers;

use App\Auth\MD5EloquentUserProvider;
use App\Filament\Admin\Forms\AdminFormLayout;
use App\Models\Admin;
use App\Support\StoredFileUrl;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::provider('md5-eloquent', function ($app, array $config) {
            return new MD5EloquentUserProvider($app['hash'], $config['model']);
        });

        $this->registerAdminAuthorization();
        $this->configureFileUploads();
        $this->configureAdminTables();
        $this->configureRowActions();
        $this->configureAdminFormActions();
        $this->configureAdminTextareas();
        $this->registerAdminAssets();
    }

    /**
     * Panel scripts that ship with the admin theme.
     */
    private function registerAdminAssets(): void
    {
        FilamentAsset::register([
            Js::make('admin-tags-limit', resource_path('js/filament/admin-tags-limit.js')),
        ]);
    }

    /**
     * Central authorization for the admin panel:
     *
     * - Super admins (role = 1) are allowed every ability.
     * - Every other admin is limited to the permissions granted to their
     *   role(s) via Shield (deny by default).
     * - Users of other guards are unaffected.
     */
    private function registerAdminAuthorization(): void
    {
        Gate::before(function ($user, string $ability): ?bool {
            if (! $user instanceof Admin) {
                return null;
            }

            if ($user->isAdmin()) {
                return true;
            }

            return null;
        });

        Action::configureUsing(function (Action $action): void {
            if ($action instanceof DeleteAction) {
                $action->authorize('delete');
            }

            if ($action instanceof DeleteBulkAction) {
                $action->authorize('deleteAny');
            }
        });
    }

    /**
     * Shared defaults for every admin table, so resources stay untouched.
     *
     * Filters sit above the content in a four-column grid and apply instantly,
     * which is why the pale "Apply filters" button is gone: there is nothing to
     * submit. `AboveContent` keeps them on screen instead of hiding them behind
     * a funnel, and Reset stays available in the card header.
     */
    private function configureAdminTables(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table
                ->filtersLayout(FiltersLayout::AboveContent)
                ->filtersFormColumns(4)
                ->deferFilters(false)
                ->defaultPaginationPageOption(25)
                ->paginationPageOptions([10, 25, 50, 100]);
        });
    }

    /**
     * Row actions render as a single "Actions" dropdown on every list page.
     * The small size keeps the trigger a 32px control instead of the default
     * medium button, which is what keeps a single-line row inside the 52-64px
     * band.
     */
    private function configureRowActions(): void
    {
        ActionGroup::configureUsing(function (ActionGroup $group): void {
            $group->size('sm');
        });
    }

    /**
     * Save / Cancel bar on every admin Create & Edit page: centre-aligned
     * and static at the end of the form. Both are Filament's own
     * documented page-level options (`BasePage::formActionsAlignment()`
     * and `BasePage::stickyFormActions()`); only resource create/edit
     * pages read them back.
     */
    private function configureAdminFormActions(): void
    {
        $alignment = AdminFormLayout::formActionsAlignment();
        $sticky = AdminFormLayout::formActionsAreSticky();

        CreateRecord::formActionsAlignment($alignment);
        CreateRecord::stickyFormActions($sticky);
        EditRecord::formActionsAlignment($alignment);
        EditRecord::stickyFormActions($sticky);
    }

    /**
     * Long text fields scroll inside themselves instead of stretching the
     * page to the height of their value. `configureUsing()` runs inside
     * `make()`, before the resource chains its own `rows()` call, so the
     * explicit row counts (meta descriptions and other short fields) are
     * kept and only the fields without one fall back to 10 rows.
     */
    private function configureAdminTextareas(): void
    {
        Textarea::configureUsing(function (Textarea $textarea): void {
            $textarea
                ->autosize(false)
                ->rows($textarea->getRows() ?? 10);
        });
    }

    /**
     * Upload hardening (H6): cap file size at 5 MB and block SVG uploads
     * (which can carry embedded scripts) via an additional server-side
     * MIME whitelist that survives component-level ->image() settings.
     *
     * The whitelist is skipped when a component explicitly accepts non-image
     * types (e.g. application/pdf), so those uploads validate against their
     * own acceptedFileTypes list instead.
     */
    private function configureFileUploads(): void
    {
        $allowedImageMimes = implode(',', [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/avif',
            'image/bmp',
            'image/tiff',
            'image/x-icon',
            'image/vnd.microsoft.icon',
        ]);

        FileUpload::configureUsing(function (FileUpload $upload) use ($allowedImageMimes): void {
            $upload
                ->maxSize(5120)
                ->getUploadedFileUsing(
                    fn (BaseFileUpload $component, string $file, string|array|null $storedFileNames): ?array => StoredFileUrl::resolve($component, $file, $storedFileNames),
                )
                ->rule(
                    "mimetypes:{$allowedImageMimes}",
                    function (FileUpload $component): bool {
                        $types = $component->getAcceptedFileTypes() ?? [];

                        if ($types === []) {
                            return true;
                        }

                        foreach ($types as $type) {
                            if (! str_starts_with((string) $type, 'image/')) {
                                return false;
                            }
                        }

                        return true;
                    },
                );
        });
    }
}
