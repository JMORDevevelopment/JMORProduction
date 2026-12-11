<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Auth\Login;
use App\Filament\Admin\Pages\Dashboard;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Stephenjude\FilamentTwoFactorAuthentication\TwoFactorAuthenticationPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->default()
            ->authGuard('admin')
            ->login(Login::class)
            ->brandName('JMOR Connection')
            ->brandLogo(asset('assets/images/logo.png'))
            ->brandLogoHeight('3rem')
            ->font('Inter')
            ->maxContentWidth(Width::Full)
            ->darkMode(false)
            ->globalSearch()
            ->colors([
                'primary' => Color::hex('#1E73E8'),
                'info' => Color::hex('#17C9F0'),
                'success' => Color::hex('#2ECC8F'),
                'warning' => Color::hex('#FDAD45'),
                'danger' => Color::hex('#E03131'),
                'orange' => Color::hex('#FD7E14'),
            ])
            ->navigationGroups([
                NavigationGroup::make('CMS')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->collapsible(),
                NavigationGroup::make('Media')
                    ->icon(Heroicon::OutlinedFilm)
                    ->collapsible(),
                NavigationGroup::make('Orders')
                    ->icon(Heroicon::OutlinedShoppingCart)
                    ->collapsible(),
                NavigationGroup::make('Inquiries')
                    ->icon(Heroicon::OutlinedInbox)
                    ->collapsible(),
                NavigationGroup::make('Users')
                    ->icon(Heroicon::OutlinedUsers)
                    ->collapsible(),
                NavigationGroup::make('Talk Show')
                    ->icon(Heroicon::OutlinedMicrophone)
                    ->collapsible(),
            ])
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.admin.topbar.back-to-site'),
            )
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('250px')
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            // Registered before the 2FA plugin so that guests are always
            // redirected to the login page before any challenge/force
            // middleware can run (the plugin appends its own middleware).
            ->authMiddleware([
                Authenticate::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
                TwoFactorAuthenticationPlugin::make()
                    ->enableTwoFactorAuthentication()
                    ->enablePasskeyAuthentication(false)
                    ->addTwoFactorMenuItem(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);
    }
}
