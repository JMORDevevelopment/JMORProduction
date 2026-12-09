<?php

use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Widgets\DashboardStatsOverview;
use App\Models\Admin;
use Filament\Facades\Filament;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    Role::findOrCreate('super_admin', 'admin');

    $this->admin = Admin::create([
        'firstname' => 'Dashboard',
        'lastname' => 'Admin',
        'email' => 'dashboard-theme-admin@test.com',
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

test('the dashboard renders the control panel subtitle', function () {
    Livewire::test(Dashboard::class)
        ->assertSee('Control panel');
});

test('the dashboard stat cards use the colourful card classes', function () {
    Livewire::test(DashboardStatsOverview::class)
        ->assertSee('jmo-stat jmo-stat--amber')
        ->assertSee('jmo-stat jmo-stat--green')
        ->assertSee('jmo-stat jmo-stat--cyan')
        ->assertSee('jmo-stat jmo-stat--orange');
});
