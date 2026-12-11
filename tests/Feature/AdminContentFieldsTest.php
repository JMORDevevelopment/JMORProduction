<?php

use App\Filament\Admin\Resources\BlogResource\Pages\CreateBlog;
use App\Filament\Admin\Resources\BrandGuidelineResource\Pages\CreateBrandGuideline;
use App\Filament\Admin\Resources\CaseStudyResource\Pages\CreateCaseStudy;
use App\Filament\Admin\Resources\EventResource\Pages\CreateEvent;
use App\Filament\Admin\Resources\GiftCardResource\Pages\CreateGiftCard;
use App\Filament\Admin\Resources\MediaResourceResource\Pages\CreateMediaResource;
use App\Filament\Admin\Resources\MediaVideoResource\Pages\CreateMediaVideo;
use App\Filament\Admin\Resources\NewsResource\Pages\CreateNews;
use App\Filament\Admin\Resources\PackageResource\Pages\CreatePackage;
use App\Filament\Admin\Resources\PageResource\Pages\CreatePage;
use App\Filament\Admin\Resources\PressReleaseResource\Pages\CreatePressRelease;
use App\Filament\Admin\Resources\RadioShowResource\Pages\CreateRadioShow;
use App\Filament\Admin\Resources\RandomActsResource\Pages\CreateRandomActs;
use App\Filament\Admin\Resources\RecommendedResource\Pages\CreateRecommended;
use App\Filament\Admin\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Admin\Resources\TalkShowTemplateResource\Pages\CreateTalkShowTemplate;
use App\Models\Admin;
use App\Models\Service;
use App\Support\MetaKeywords;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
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

/**
 * The named field instance from a create page's form schema.
 */
function adminFormField(string $page, string $name): ?Field
{
    $schema = Livewire::test($page)->instance()->getSchema('form');

    foreach ($schema->getFlatComponents() as $component) {
        if ($component instanceof Field && $component->getName() === $name) {
            return $component;
        }
    }

    return null;
}

// ─── Rich editor for HTML content ─────────────────────────────────────

test('every html content field uses the rich editor', function (string $page, string $field) {
    expect(adminFormField($page, $field))->toBeInstanceOf(RichEditor::class);
})->with([
    'blog' => [CreateBlog::class, 'description'],
    'brand guidelines' => [CreateBrandGuideline::class, 'description'],
    'pages' => [CreatePage::class, 'description'],
    'services' => [CreateService::class, 'description'],
    'case studies' => [CreateCaseStudy::class, 'description'],
    'media resources' => [CreateMediaResource::class, 'description'],
    'events' => [CreateEvent::class, 'description'],
    'news' => [CreateNews::class, 'description'],
    'recommended' => [CreateRecommended::class, 'description'],
    'press releases' => [CreatePressRelease::class, 'description'],
    'media videos' => [CreateMediaVideo::class, 'description'],
    'random acts' => [CreateRandomActs::class, 'description'],
    'radio shows' => [CreateRadioShow::class, 'description'],
    'talk show templates' => [CreateTalkShowTemplate::class, 'content'],
    'packages' => [CreatePackage::class, 'description'],
    'gift cards' => [CreateGiftCard::class, 'description'],
]);

// ─── Meta keywords as tags ───────────────────────────────────────────

test('every meta keywords field uses the shared tags input', function (string $page, string $field) {
    $component = adminFormField($page, $field);

    expect($component)->toBeInstanceOf(TagsInput::class)
        ->and($component->getSeparator())->toBe(',');
})->with([
    'blog' => [CreateBlog::class, 'meta_keywords'],
    'brand guidelines' => [CreateBrandGuideline::class, 'meta_keywords'],
    'pages' => [CreatePage::class, 'meta_keywords'],
    'services' => [CreateService::class, 'keywords'],
    'case studies' => [CreateCaseStudy::class, 'meta_keywords'],
    'media resources' => [CreateMediaResource::class, 'meta_keywords'],
    'events' => [CreateEvent::class, 'meta_keywords'],
    'recommended' => [CreateRecommended::class, 'meta_keywords'],
    'press releases' => [CreatePressRelease::class, 'meta_keywords'],
    'media videos' => [CreateMediaVideo::class, 'meta_keywords'],
    'random acts' => [CreateRandomActs::class, 'meta_keywords'],
    'radio shows' => [CreateRadioShow::class, 'meta_keywords'],
]);

test('meta keywords are split on commas and stored in one canonical format', function () {
    expect(MetaKeywords::split(' hoa,grow, technology ,,IT '))->toBe(['hoa', 'grow', 'technology', 'IT'])
        ->and(MetaKeywords::split(['one', ' two ']))->toBe(['one', 'two'])
        ->and(MetaKeywords::join('hoa,grow, technology'))->toBe('hoa, grow, technology')
        ->and(MetaKeywords::join(null))->toBe('')
        ->and(MetaKeywords::field()->getName())->toBe('meta_keywords')
        ->and(MetaKeywords::field('keywords')->getName())->toBe('keywords');
});

test('services edit page renders the rich editor and the keyword tags', function () {
    $service = Service::create([
        'title' => 'QA Layout Service',
        'link' => 'qa-layout-service',
        'description' => '<p>Content</p>',
        'image' => '',
        'meta_title' => '',
        'meta_description' => '',
        'keywords' => 'alpha, beta',
    ]);

    $html = $this->get(route('filament.admin.resources.services.edit', $service))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('fi-fo-rich-editor')
        ->toContain('fi-fo-tags-input')
        ->toContain('alpha')
        ->toContain('beta');

    $service->delete();
});
