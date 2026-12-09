<?php

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\BlogResource\Pages\CreateBlog;
use App\Models\Admin;
use App\Models\Blog;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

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
    ]);

    $this->admin->forceFill([
        'two_factor_secret' => encrypt('test-two-factor-secret'),
        'two_factor_confirmed_at' => now(),
    ])->save();
    $this->admin->setTwoFactorChallengePassed();

    $this->actingAs($this->admin, 'admin');
});

function blogFormLayout(Schema $schema): Group
{
    return collect($schema->getComponents())
        ->first(fn ($component) => ($component->getExtraAttributes()['class'] ?? '') === 'admin-form');
}

/**
 * Field names keyed by the card (section heading) they are grouped under.
 *
 * @return array<string, list<string>>
 */
function blogFormCards(): array
{
    $layout = blogFormLayout(Livewire::test(CreateBlog::class)->instance()->getSchema('form'));

    $cards = [];

    foreach ($layout->getDefaultChildComponents() as $column) {
        foreach ($column->getDefaultChildComponents() as $card) {
            $cards[$card->getHeading()] = array_map(
                fn ($field) => $field->getName(),
                $card->getDefaultChildComponents(),
            );
        }
    }

    return $cards;
}

// ─── Blog form structure ──────────────────────────────────────────────

test('blog form groups its fields into the shared cards', function () {
    expect(blogFormCards())->toBe([
        'Content' => ['link', 'name', 'image', 'description'],
        'SEO Settings' => ['meta_title', 'meta_description', 'meta_keywords'],
        'Publish' => ['published'],
    ]);
});

test('blog form uses the shared two column layout', function () {
    $layout = blogFormLayout(Livewire::test(CreateBlog::class)->instance()->getSchema('form'));

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns)->toHaveCount(2)
        ->and($columns[0]->getExtraAttributes())->toHaveKey('class', 'admin-form__main')
        ->and($columns[1]->getExtraAttributes())->toHaveKey('class', 'admin-form__side');
});

// ─── Blog create / edit pages ─────────────────────────────────────────

test('blog create page renders the shared layout and cards', function () {
    $html = $this->get(route('filament.admin.resources.blogs.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('admin-form')
        ->toContain('admin-form__main')
        ->toContain('admin-form__side')
        ->toContain('Content')
        ->toContain('SEO Settings')
        ->toContain('Publish');
});

test('blog create page renders the target labels', function () {
    $html = $this->get(route('filament.admin.resources.blogs.create'))->assertOk()->getContent();

    $labels = ['Slug', 'Title', 'Image', 'Content', 'Meta Title', 'Meta Description', 'Meta Keywords', 'Publish At'];

    $missing = array_values(array_filter($labels, fn (string $label) => ! str_contains($html, $label)));

    expect($missing)->toBe([]);
});

test('blog edit page renders the shared layout and cards', function () {
    $blog = Blog::create([
        'name' => 'Existing Post',
        'link' => 'blog/existing-post',
        'description' => 'Body',
        'image' => '',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'published' => now(),
    ]);

    $html = $this->get(route('filament.admin.resources.blogs.edit', $blog))->assertOk()->getContent();

    expect($html)
        ->toContain('admin-form')
        ->toContain('admin-form__main')
        ->toContain('admin-form__side')
        ->toContain('SEO Settings');
});

// ─── Shared layout component ──────────────────────────────────────────

test('admin form layout wraps main and side columns in the shared wrapper', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    expect($layout)->toBeInstanceOf(Group::class)
        ->and($layout->getExtraAttributes())->toHaveKey('class', 'admin-form');
});

test('admin form layout keeps the main and side columns as separate groups', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns)->toHaveCount(2)
        ->and($columns[0]->getExtraAttributes())->toHaveKey('class', 'admin-form__main')
        ->and($columns[1]->getExtraAttributes())->toHaveKey('class', 'admin-form__side');
});

test('admin form layout cards are sections carrying the shared card class', function () {
    $card = AdminFormLayout::card('SEO Settings', []);

    expect($card)->toBeInstanceOf(Section::class)
        ->and($card->getExtraAttributes())->toHaveKey('class', 'admin-form__card')
        ->and($card->getHeading())->toBe('SEO Settings');
});

// ─── Shared stylesheet ────────────────────────────────────────────────

test('admin form stylesheet is imported by the admin theme', function () {
    $theme = file_get_contents(resource_path('css/filament/admin/theme.css'));

    expect($theme)->toContain("@import './forms.css';");
});

test('admin form stylesheet defines the design tokens in one place', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    foreach ([
        '--af-page-bg',
        '--af-card',
        '--af-primary',
        '--af-navy',
        '--af-border',
        '--af-error',
        '--af-radius-card',
        '--af-radius-control',
    ] as $token) {
        expect($css)->toContain("{$token}:");
    }
});
