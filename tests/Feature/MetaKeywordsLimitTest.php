<?php

use App\Filament\Admin\Resources\BlogResource\Pages\CreateBlog;
use App\Filament\Admin\Resources\ServiceResource\Pages\CreateService;
use App\Models\Admin;
use App\Models\Blog;
use App\Support\MetaKeywords;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->admin = Admin::create([
        'firstname' => 'Test',
        'lastname' => 'Admin',
        'email' => 'limit-admin@test.com',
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
});

test('the keywords field carries the limit rule and the client limiter', function () {
    $field = MetaKeywords::field();

    $rules = implode(' ', array_map(
        fn ($rule) => is_string($rule) ? $rule : '',
        $field->getValidationRules(),
    ));

    expect($rules)->toContain('max:255');

    $alpine = json_encode($field->getExtraAlpineAttributes());
    expect($alpine)->toContain('jmorTagsLimit')
        ->and($alpine)->toContain('255');

    $serviceField = MetaKeywords::field('keywords', 100);
    $serviceRules = implode(' ', array_map(
        fn ($rule) => is_string($rule) ? $rule : '',
        $serviceField->getValidationRules(),
    ));

    expect($serviceRules)->toContain('max:100')
        ->and(json_encode($serviceField->getExtraAlpineAttributes()))->toContain('100');
});

test('a combined keyword value over 255 characters is refused on save and 255 is accepted', function () {
    $component = Livewire::test(CreateBlog::class)
        ->set('data.name', 'Keyword Limit Post')
        ->set('data.link', 'blog/keyword-limit-post')
        ->set('data.description', '<p>Body</p>')
        ->set('data.meta_keywords', ['a'.str_repeat('a', 149), 'b'.str_repeat('b', 149)]);

    $component->call('create')->assertHasFormErrors(['meta_keywords']);

    expect(Blog::query()->where('link', 'blog/keyword-limit-post')->exists())->toBeFalse();

    $component
        ->set('data.meta_keywords', ['a'.str_repeat('a', 149), 'b'.str_repeat('b', 103)]) // 150 + 2 + 104 = 256? keep 255 below
        ->assertHasFormErrors(['meta_keywords']);

    $component
        ->set('data.meta_keywords', ['a'.str_repeat('a', 149), 'b'.str_repeat('b', 102)]) // 150 + 2 + 103 = 255
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Blog::query()->where('link', 'blog/keyword-limit-post')->value('meta_keywords'))
        ->toBe('a'.str_repeat('a', 149).', b'.str_repeat('b', 102));
});

test('the service keywords field uses its 100 character limit', function () {
    Livewire::test(CreateService::class)
        ->set('data.title', 'Keyword Limit Service')
        ->set('data.link', 'keyword-limit-service')
        ->set('data.description', '<p>Body</p>')
        ->set('data.keywords', ['k'.str_repeat('k', 100)])
        ->call('create')
        ->assertHasFormErrors(['keywords']);
});

test('the gift card coupon column fits 255 characters', function () {
    $column = DB::selectOne('SHOW COLUMNS FROM `gift_card` WHERE Field = ?', ['coupon_number']);

    expect(strtolower((string) $column->Type))->toBe('varchar(255)');
});
