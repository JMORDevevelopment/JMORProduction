<?php

use App\Models\Page;
use Illuminate\Http\Request;

const PAGE_MEDIA_MIGRATION = '2026_12_07_100000_restore_page_images_and_contextual_links.php';

function restorePageMedia(): void
{
    $migration = include database_path('migrations/'.PAGE_MEDIA_MIGRATION);
    $migration->up();
}

function mediaPage(array $attributes): Page
{
    return Page::updateOrCreate(['link' => $attributes['link']], array_merge([
        'name' => 'Fixture',
        'priority' => 0,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => '<p>Fixture body</p>',
        'image' => '',
        'form_id' => 0,
        'menu_status' => 0,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
    ], $attributes));
}

test('content pages without a feature image receive an approved image', function () {
    mediaPage(['link' => 'cpa-firms', 'name' => 'CPA Firms', 'description' => '<p>Accounting firms</p>']);
    mediaPage(['link' => 'the-jmor-blog', 'name' => 'The JMOR Blog', 'description' => '<p>Blog</p>']);

    restorePageMedia();

    expect(Page::where('link', 'cpa-firms')->value('image'))
        ->toBe('assets/images/pages/it-service-providers.jpg')
        ->and(Page::where('link', 'the-jmor-blog')->value('image'))
        ->toBe('assets/images/pages/technology-guides.jpg');
});

test('an editor supplied page image is never overwritten', function () {
    mediaPage([
        'link' => 'solutions',
        'name' => 'Solutions',
        'image' => 'assets/images/pages/custom.jpg',
    ]);

    restorePageMedia();

    expect(Page::where('link', 'solutions')->value('image'))
        ->toBe('assets/images/pages/custom.jpg');
});

test('legal policy pages are not given promotional imagery', function () {
    mediaPage(['link' => 'refund-policy', 'name' => 'Refund Policy']);
    mediaPage(['link' => 'terms-and-conditions', 'name' => 'Terms and Conditions']);

    restorePageMedia();

    expect(Page::where('link', 'refund-policy')->value('image'))->toBe('')
        ->and(Page::where('link', 'terms-and-conditions')->value('image'))->toBe('');
});

test('industry pages gain natural contextual internal links', function () {
    mediaPage([
        'link' => 'cpa-firms',
        'name' => 'CPA Firms',
        'description' => '<p>For more information about our backup software, you can click here. Our Electronic File Management System (EFM) keeps records safe.</p><p>Together we can develop a Disaster Management and Recovery Plan.</p>',
    ]);

    restorePageMedia();

    $description = Page::where('link', 'cpa-firms')->value('description');

    expect($description)
        ->toContain('<a href="/network-cyber-security-internet-safety">backup software</a>')
        ->toContain('<a href="/custom-built-solutions">Electronic File Management System (EFM)</a>')
        ->toContain('<a href="/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection">Disaster Management and Recovery Plan</a>');

    $this->get(route('cpa-firms'))
        ->assertSuccessful()
        ->assertSee('class="jm-frame page-feature-image', false)
        ->assertSee('href="/network-cyber-security-internet-safety"', false);
});

test('the image and link restoration is idempotent', function () {
    mediaPage([
        'link' => 'cpa-firms',
        'name' => 'CPA Firms',
        'description' => '<p>Our backup software keeps records safe.</p>',
    ]);

    restorePageMedia();
    restorePageMedia();

    $description = Page::where('link', 'cpa-firms')->value('description');

    expect(substr_count($description, '<a href="/network-cyber-security-internet-safety">backup software</a>'))->toBe(1)
        ->and(Page::where('link', 'cpa-firms')->value('image'))->toBe('assets/images/pages/it-service-providers.jpg');
});

test('existing anchors are not nested or duplicated', function () {
    mediaPage([
        'link' => 'cpa-firms',
        'name' => 'CPA Firms',
        'description' => '<p>Our <a href="/network-cyber-security-internet-safety">backup software</a> keeps records safe.</p>',
    ]);

    restorePageMedia();
    restorePageMedia();

    $description = Page::where('link', 'cpa-firms')->value('description');

    expect(substr_count($description, '<a '))->toBe(1)
        ->and(substr_count($description, 'backup software'))->toBe(1);
});

test('every configured image and internal link target resolves', function () {
    $migration = include database_path('migrations/'.PAGE_MEDIA_MIGRATION);
    $reflection = new ReflectionClass($migration);
    $images = $reflection->getConstant('IMAGES');
    $links = $reflection->getConstant('LINKS');
    $router = app('router');

    foreach ($images as $link => $image) {
        expect(file_exists(public_path($image)))->toBeTrue("Missing image for {$link}: {$image}");
    }

    foreach ($links as [$pageLink, $anchor, $href]) {
        expect($href)->toStartWith('/');
        expect(fn () => $router->getRoutes()->match(Request::create($href)))
            ->not->toThrow(Exception::class, "Dead link on {$pageLink}: {$href}");
    }
});
