<?php

use App\Filament\Admin\Pages\Auth\Login;
use App\Models\Admin;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Stephenjude\FilamentTwoFactorAuthentication\TwoFactorAuthenticationProvider;

beforeEach(function () {
    RateLimiter::clear(
        'livewire-rate-limiter:'.sha1(Login::class.'|authenticate|'.request()->ip()),
    );

    $this->admin = Admin::create([
        'firstname' => 'Test',
        'lastname' => 'Admin',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'role' => 1,
        'image' => '',
        'last_login' => now(),
        'date_register' => now(),
        'auth_mode' => 'both',
    ]);
});

/**
 * Enrol the current test admin for TOTP and return the plain-text secret.
 */
function enrolTwoFactor(Admin $admin): string
{
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();

    $admin->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $secret;
}

/**
 * Field name => hidden flag for every component on the login form.
 *
 * @return array<string, bool>
 */
function loginFieldVisibility($component): array
{
    return collect($component->instance()->getSchema('form')->getComponents(true, true))
        ->mapWithKeys(fn ($field) => [$field->getName() => $field->isHidden()])
        ->all();
}

// ─── Field visibility ─────────────────────────────────────────────────

test('login page does not render the two factor fields', function () {
    $html = $this->get(route('filament.admin.auth.login'))->assertOk()->getContent();

    expect($html)
        ->not->toContain('Authenticator Code')
        ->not->toContain('Recovery Code');
});

test('login form hides the two factor fields before authentication', function () {
    $visibility = loginFieldVisibility(Livewire::test(Login::class));

    expect($visibility['email'])->toBeFalse()
        ->and($visibility['password'])->toBeFalse()
        ->and($visibility['remember'])->toBeFalse()
        ->and($visibility['code_type'])->toBeTrue()
        ->and($visibility['otp_code'])->toBeTrue()
        ->and($visibility['recovery_code'])->toBeTrue();
});

// ─── Step 1: credentials ──────────────────────────────────────────────

test('account without two factor logs in immediately', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate');

    expect($component->errors())->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->toBeNull()
        ->and(auth('admin')->check())->toBeTrue();
});

test('correct password stages the challenge instead of logging in', function () {
    enrolTwoFactor($this->admin);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate');

    $visibility = loginFieldVisibility($component);

    expect($component->errors())->toBeEmpty()
        ->and(auth('admin')->check())->toBeFalse()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->not->toBeNull()
        ->and($visibility['email'])->toBeTrue()
        ->and($visibility['password'])->toBeTrue()
        ->and($visibility['code_type'])->toBeFalse()
        ->and($visibility['otp_code'])->toBeFalse();
});

test('wrong password never stages the challenge', function () {
    enrolTwoFactor($this->admin);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'wrong-password')
        ->call('authenticate');

    expect($component->errors())->not->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->toBeNull()
        ->and(auth('admin')->check())->toBeFalse();
});

test('unknown email never stages the challenge', function () {
    $component = Livewire::test(Login::class)
        ->set('data.email', 'nobody@test.com')
        ->set('data.password', 'password')
        ->call('authenticate');

    expect($component->errors())->not->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->toBeNull()
        ->and(auth('admin')->check())->toBeFalse();
});

test('password only account is never challenged', function () {
    enrolTwoFactor($this->admin);
    $this->admin->update(['auth_mode' => 'password']);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate');

    expect($component->errors())->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->toBeNull()
        ->and(auth('admin')->check())->toBeTrue();
});

test('two factor only account is challenged without a password', function () {
    enrolTwoFactor($this->admin);
    $this->admin->update(['auth_mode' => '2fa']);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->call('authenticate');

    expect($component->errors())->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->not->toBeNull()
        ->and(auth('admin')->check())->toBeFalse();
});

test('two factor only account without an enrolled authenticator fails', function () {
    $this->admin->update(['auth_mode' => '2fa']);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->call('authenticate');

    expect($component->errors())->not->toBeEmpty()
        ->and($component->instance()->userUndertakingMultiFactorAuthentication)->toBeNull();
});

// ─── Step 2: challenge ────────────────────────────────────────────────

test('wrong authenticator code keeps the challenge open', function () {
    enrolTwoFactor($this->admin);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->set('data.otp_code', '000000')
        ->call('authenticate');

    expect($component->errors())->toHaveKey('data.otp_code')
        ->and(auth('admin')->check())->toBeFalse();
});

test('valid authenticator code completes the login', function () {
    $secret = enrolTwoFactor($this->admin);
    $otp = app(Google2FA::class)->getCurrentOtp($secret);

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->set('data.otp_code', $otp)
        ->call('authenticate');

    expect($component->errors())->toBeEmpty()
        ->and(auth('admin')->check())->toBeTrue()
        ->and(auth('admin')->id())->toBe($this->admin->getKey());
});

test('recovery code completes the login', function () {
    enrolTwoFactor($this->admin);
    $this->admin->forceFill([
        'two_factor_recovery_codes' => encrypt(json_encode(['ABCD1234'])),
    ])->save();

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->set('data.code_type', 'recovery')
        ->set('data.recovery_code', 'ABCD1234')
        ->call('authenticate');

    expect($component->errors())->toBeEmpty()
        ->and(auth('admin')->check())->toBeTrue();
});

test('wrong recovery code keeps the challenge open', function () {
    enrolTwoFactor($this->admin);
    $this->admin->forceFill([
        'two_factor_recovery_codes' => encrypt(json_encode(['ABCD1234'])),
    ])->save();

    $component = Livewire::test(Login::class)
        ->set('data.email', 'admin@test.com')
        ->set('data.password', 'password')
        ->call('authenticate')
        ->set('data.code_type', 'recovery')
        ->set('data.recovery_code', 'WRONGCODE')
        ->call('authenticate');

    expect($component->errors())->toHaveKey('data.recovery_code')
        ->and(auth('admin')->check())->toBeFalse();
});
