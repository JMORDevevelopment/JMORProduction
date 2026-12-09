<?php

use App\Models\Admin;
use Filament\Facades\Filament;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    Role::findOrCreate('super_admin', 'admin');

    $this->admin = Admin::create([
        'firstname' => 'Theme',
        'lastname' => 'Admin',
        'email' => 'theme-admin@test.com',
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
});

test('the admin panel uses the custom theme and palette', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getViteTheme())->toContain('resources/css/filament/admin/theme.css')
        ->and($panel->hasDarkMode())->toBeFalse()
        ->and($panel->getColors())->toHaveKeys(['primary', 'info', 'success', 'warning', 'danger', 'orange']);
});

test('the top bar shows a back to website link for signed in admins', function () {
    $this->get('/admin')->assertSuccessful()->assertSee('Back to Website');
});
