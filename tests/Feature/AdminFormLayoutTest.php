<?php

use App\Filament\Admin\Forms\AdminFormLayout;
use App\Filament\Admin\Resources\BlogResource\Pages\CreateBlog;
use App\Filament\Admin\Resources\BlogResource\Pages\EditBlog;
use App\Models\Admin;
use App\Models\Blog;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Gate;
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
 * Declarations of the first stylesheet rule whose selector contains the fragment.
 */
function adminFormStylesheetBlock(string $css, string $selectorFragment): string
{
    foreach (explode('}', $css) as $block) {
        $parts = explode('{', $block, 2);

        if (count($parts) === 2 && str_contains(preg_replace('/\s+/', ' ', $parts[0]), $selectorFragment)) {
            return $parts[1];
        }
    }

    return '';
}

/**
 * Declarations of the stylesheet rule whose whole selector is the given one.
 */
function adminFormStylesheetExactBlock(string $css, string $selector): string
{
    $css = (string) preg_replace('/\/\*.*?\*\//s', '', $css);

    foreach (explode('}', $css) as $block) {
        $parts = explode('{', $block, 2);

        if (count($parts) === 2 && trim(preg_replace('/\s+/', ' ', $parts[0])) === $selector) {
            return $parts[1];
        }
    }

    return '';
}

/**
 * WCAG 2.x contrast ratio between two `#rrggbb` colours.
 */
function adminFormContrastRatio(string $foreground, string $background): float
{
    $luminance = static function (string $hex): float {
        $weights = [0.2126, 0.7152, 0.0722];
        $total = 0.0;

        foreach (str_split(substr($hex, 1), 2) as $index => $channel) {
            $value = hexdec($channel) / 255;

            $total += $weights[$index] * ($value <= 0.03928
                ? $value / 12.92
                : (($value + 0.055) / 1.055) ** 2.4);
        }

        return $total;
    };

    [$lighter, $darker] = [$luminance($foreground), $luminance($background)];

    if ($lighter < $darker) {
        [$lighter, $darker] = [$darker, $lighter];
    }

    return ($lighter + 0.05) / ($darker + 0.05);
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
        'Content' => ['link', 'name', 'description'],
        'SEO Settings' => ['meta_title', 'meta_description', 'meta_keywords'],
        'Image' => ['image'],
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

test('blog form keeps the image card ahead of the publish card in the right column', function () {
    $layout = blogFormLayout(Livewire::test(CreateBlog::class)->instance()->getSchema('form'));

    $side = collect($layout->getDefaultChildComponents())[1];

    $headings = collect($side->getDefaultChildComponents())
        ->map(fn ($card) => $card->getHeading())
        ->all();

    expect($headings)->toBe(['Image', 'Publish']);
});

// ─── Automatic split for the remaining resources ──────────────────────

test('auto layout files uploads, dates and flags into the side column', function () {
    $layout = AdminFormLayout::auto([
        TextInput::make('name'),
        FileUpload::make('image'),
        DateTimePicker::make('published'),
        TextInput::make('priority'),
        Textarea::make('description'),
    ]);

    $columns = collect($layout->getDefaultChildComponents());
    $mainCards = collect($columns[0]->getDefaultChildComponents());
    $sideCards = collect($columns[1]->getDefaultChildComponents());

    expect($mainCards->map(fn ($card) => $card->getHeading())->all())->toBe(['Details'])
        ->and(array_map(fn ($field) => $field->getName(), $mainCards[0]->getDefaultChildComponents()))
        ->toBe(['name', 'description'])
        ->and($sideCards->map(fn ($card) => $card->getHeading())->all())
        ->toBe(['Media', 'Schedule', 'Settings']);
});

test('auto layout keeps a form of plain fields in one full width card', function () {
    $layout = AdminFormLayout::auto([TextInput::make('name')]);

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns)->toHaveCount(1)
        ->and($columns[0]->getColumnSpan())->toHaveKey('default', 'full')
        ->and($columns[0]->getDefaultChildComponents()[0]->getHeading())->toBe('Details');
});

test('auto layout leaves a form authored from sections as its own cards', function () {
    $layout = AdminFormLayout::auto([
        AdminFormLayout::card('Gift Card Details', [TextInput::make('name')]),
        AdminFormLayout::card('Media', [FileUpload::make('image')]),
    ]);

    $mainCards = collect($layout->getDefaultChildComponents()[0]->getDefaultChildComponents());

    expect($mainCards->map(fn ($card) => $card->getHeading())->all())
        ->toBe(['Gift Card Details', 'Media']);
});

test('every admin resource form uses the shared create and edit shell', function () {
    $missing = [];

    foreach (glob(app_path('Filament/Admin/Resources/*.php')) as $file) {
        $source = file_get_contents($file);

        if (! str_contains($source, 'public static function form(')) {
            continue;
        }

        if (! str_contains($source, 'AdminFormLayout::auto(') && ! str_contains($source, 'AdminFormLayout::make(')) {
            $missing[] = basename($file, '.php');
        }
    }

    expect($missing)->toBe([]);
});

test('other resources render the shared layout', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)
        ->toContain('admin-form__main')
        ->toContain('admin-form__side');
})->with([
    'news create page' => ['filament.admin.resources.news.create'],
    'packages create page' => ['filament.admin.resources.packages.create'],
]);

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

// ─── Responsive grid ──────────────────────────────────────────────────

test('admin form layout declares one column by default and three from lg', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    expect($layout->getAllColumns())
        ->toHaveKey('default', 1)
        ->toHaveKey('lg', 3);
});

test('admin form layout spans the main group over two columns and the side group over one', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns[0]->getColumnSpan())
        ->toHaveKey('default', 1)
        ->toHaveKey('lg', 2)
        ->and($columns[1]->getColumnSpan())
        ->toHaveKey('default', 1)
        ->toHaveKey('lg', 1);
});

test('admin form layout without a side column spans the main group across the whole row', function () {
    $layout = AdminFormLayout::make(main: [AdminFormLayout::card('Content', [])]);

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns[0]->getColumnSpan())->toHaveKey('default', 'full');
});

test('admin form layout spans every column of the page form grid', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    // Filament gives the page form schema a two column grid unless the
    // resource overrides it, so the shell must span both columns to reach
    // the full content width.
    expect($layout->getColumnSpan())->toHaveKey('default', 'full');
});

test('blog create page renders the responsive grid classes', function () {
    $html = $this->get(route('filament.admin.resources.blogs.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('lg:fi-grid-cols')
        ->toContain('--cols-lg: repeat(3, minmax(0, 1fr))')
        ->toContain('lg:fi-grid-col-span');
});

// ─── Form actions ─────────────────────────────────────────────────────

test('admin form action bar uses the documented centre alignment and is not sticky', function () {
    expect(AdminFormLayout::formActionsAlignment())->toBe(Alignment::Center)
        ->and(AdminFormLayout::formActionsAreSticky())->toBeFalse()
        ->and(CreateRecord::$formActionsAlignment)->toBe(Alignment::Center)
        ->and(CreateRecord::$formActionsAreSticky)->toBeFalse()
        ->and(EditRecord::$formActionsAlignment)->toBe(Alignment::Center)
        ->and(EditRecord::$formActionsAreSticky)->toBeFalse();
});

test('blog create page renders a centred static action row', function () {
    $html = $this->get(route('filament.admin.resources.blogs.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('fi-align-center')
        ->not->toContain('filamentActionsSchemaComponent');
});

// ─── Shared stylesheet ────────────────────────────────────────────────

test('admin form stylesheet is imported by the admin theme', function () {
    $theme = file_get_contents(resource_path('css/filament/admin/theme.css'));

    expect($theme)->toContain("@import './forms.css';");
});

test('admin list actions dropdown is lifted above the sticky cells of later rows', function () {
    $css = file_get_contents(resource_path('css/filament/admin/theme.css'));

    expect($css)
        ->toContain('.fi-ta-table tbody .fi-ta-row:has(.fi-ta-actions [aria-expanded="true"]) > td:has(> .fi-ta-actions)')
        ->toContain('z-index: 3;');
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

test('admin form stylesheet keeps the action row static at the end of the form', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect($css)
        ->not->toContain('padding-bottom: 5rem')
        ->not->toContain('.fi-sc-actions.fi-sticky')
        ->not->toContain('position: sticky');

    $block = adminFormStylesheetBlock($css, '.fi-sc-actions');

    expect($block)->toContain('padding-block: 1.5rem');
});

test('admin form stylesheet caps long text fields and scrolls them internally', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    $textarea = adminFormStylesheetExactBlock($css, '.admin-form .fi-fo-textarea textarea');

    expect($textarea)
        ->toContain('max-height: 24rem')
        ->toContain('overflow-y: auto')
        ->toContain('resize: vertical');

    $editor = adminFormStylesheetExactBlock($css, '.admin-form .fi-fo-rich-editor .fi-fo-rich-editor-content');

    expect($editor)
        ->toContain('min-height: 18rem')
        ->toContain('max-height: 22rem')
        ->toContain('overflow-y: auto');
});

test('long text areas default to ten rows without overriding explicit row counts', function () {
    expect(Textarea::make('description')->getRows())->toBe(10)
        ->and(Textarea::make('description')->shouldAutosize())->toBeFalse()
        ->and(Textarea::make('meta_description')->rows(3)->getRows())->toBe(3);
});

test('admin form stylesheet leaves the column split to the schema', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect($css)
        ->toContain('@media (min-width: 1024px)')
        ->not->toContain('minmax(0, 7fr)')
        ->not->toContain('justify-content: center');
});

test('admin form stylesheet keeps field labels blue, bold and outside the control box', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    $labelBlock = adminFormStylesheetBlock($css, '.admin-form .fi-fo-field-label-content');

    expect($labelBlock)
        ->toContain('color: var(--af-primary)')
        ->toContain('font-weight: 600');
});

test('admin form stylesheet never paints the field wrapper that holds the label', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    $wrapperBlocks = collect(explode('}', $css))
        ->map(fn (string $block) => explode('{', $block, 2))
        ->filter(fn (array $parts) => count($parts) === 2)
        ->filter(fn (array $parts) => str_contains($parts[0], '.fi-fo-textarea-wrp')
            || str_contains($parts[0], '.fi-fo-tags-input-wrp'))
        ->values();

    expect($wrapperBlocks)->not->toBeEmpty();

    foreach ($wrapperBlocks as $block) {
        expect($block[1])
            ->not->toContain('background-color: var(--af-field-bg)')
            ->not->toContain('border: 1px solid var(--af-border)');
    }
});

// ─── Header delete action ─────────────────────────────────────────────

test('admin form stylesheet paints the header delete action as a solid danger button', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    $block = adminFormStylesheetBlock($css, '.fi-header-actions-ctn .fi-color-danger');

    expect($block)
        ->toContain('background-color: var(--af-error)')
        ->toContain('border-color: var(--af-error)')
        ->toContain('color: #fff');
});

test('admin delete action text clears the WCAG AA contrast threshold', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect(preg_match('/--af-error:\s*(#[0-9a-f]{6})/i', $css, $matches))->toBe(1);

    expect(adminFormContrastRatio('#ffffff', $matches[1]))
        ->toBeGreaterThanOrEqual(4.5);
});

test('blog edit page keeps a confirmed delete action behind the delete permission', function () {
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

    $delete = collect(invade(Livewire::test(EditBlog::class, ['record' => $blog->id])->instance())->getHeaderActions())
        ->first(fn ($action) => $action->getName() === 'delete');

    expect($delete)->not->toBeNull()
        ->and($delete->isConfirmationRequired())->toBeTrue();

    $limited = Admin::create([
        'firstname' => 'Limited',
        'lastname' => 'Editor',
        'email' => 'limited.blog.editor@test.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'role' => 0,
        'image' => '',
        'last_login' => now(),
        'date_register' => now(),
    ]);

    expect(Gate::forUser($this->admin)->allows('Delete:Blog'))->toBeTrue()
        ->and(Gate::forUser($limited)->denies('Delete:Blog'))->toBeTrue();
});

// ─── Create / edit surfaces ───────────────────────────────────────────

test('admin form stylesheet gives create and edit cards a white surface with a soft shadow', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect(preg_match('/--af-card:\s*(#[0-9a-f]{6})/i', $css, $card))->toBe(1)
        ->and(strtolower($card[1]))->toBe('#ffffff');

    expect(preg_match('/--af-shadow:\s*([^;]+);/', $css, $shadow))->toBe(1)
        ->and($shadow[1])->not->toContain('none');

    $block = adminFormStylesheetBlock($css, '.admin-form .fi-section');

    expect($block)
        ->toContain('background-color: var(--af-card)')
        ->toContain('box-shadow: var(--af-shadow)');
});

test('admin form stylesheet paints the create and edit page heading navy', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect(preg_match('/--af-navy:\s*(#[0-9a-f]{6})/i', $css, $navy))->toBe(1)
        ->and(strtolower($navy[1]))->toBe('#1b2340');

    $block = adminFormStylesheetBlock($css, '.fi-header-heading');

    expect($block)->toContain('color: var(--af-navy)');
});

test('admin form stylesheet centres a solid blue submit button beside a secondary cancel button', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    expect(preg_match('/--af-primary:\s*(#[0-9a-f]{6})/i', $css, $primary))->toBe(1)
        ->and(strtolower($primary[1]))->toBe('#1e73e8');

    $submit = adminFormStylesheetBlock($css, ".fi-btn[type='submit']");

    expect($submit)
        ->toContain('background-color: var(--af-primary)')
        ->toContain('color: #fff');

    $cancel = adminFormStylesheetBlock($css, ".fi-btn:not([type='submit'])");

    expect($cancel)
        ->toContain('background-color: var(--af-card)')
        ->toContain('color: var(--af-navy)');

    expect(AdminFormLayout::formActionsAlignment())->toBe(Alignment::Center);
});

test('blog create page still enforces its required fields', function () {
    $before = Blog::count();

    Livewire::test(CreateBlog::class)
        ->set('data.name', '')
        ->set('data.description', '')
        ->call('create')
        ->assertHasFormErrors(['name', 'description']);

    expect(Blog::count())->toBe($before);
});
