<?php

use App\Models\Blog;
use App\Models\BrandGuideline;
use App\Models\CaseStudy;
use App\Models\Event;
use App\Models\MediaResource;
use App\Models\MediaVideo;
use App\Models\News;
use App\Models\Package;
use App\Models\Page;
use App\Models\PressRelease;
use App\Models\RadioShow;
use App\Models\RandomActsOfKindness;
use App\Models\Recommended;
use App\Models\Service;
use App\Services\SearchService;

function globalSearchText(string $type): array
{
    return [
        'name' => $type.' ZXQSEARCH',
        'title' => $type.' ZXQSEARCH',
        'link' => Str::slug($type).'-zxqsearch',
        'description' => '<p>'.$type.' body copy</p>',
        'image' => '',
        'published' => '2024-01-01 00:00:00',
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
    ];
}

test('global search returns every public content type', function () {
    Blog::create(globalSearchText('Blog'));
    Page::create(array_merge(globalSearchText('Page'), [
        'priority' => 1,
        'menu_location' => 1,
    ]));
    News::create(array_merge(globalSearchText('News'), [
        'priority' => 1,
        'type' => 'news',
    ]));
    CaseStudy::create(globalSearchText('Case Study'));
    Service::create(array_merge(globalSearchText('Service'), [
        'keywords' => '',
    ]));
    PressRelease::create(globalSearchText('Press Release'));
    RadioShow::create(array_merge(globalSearchText('Radio Show'), [
        'show_date' => '2024-01-01',
        'category_id' => 1,
    ]));
    Event::create(globalSearchText('Event'));
    MediaResource::create(globalSearchText('Media Resource'));
    MediaVideo::create(array_merge(globalSearchText('Video'), [
        'video_link' => 'https://example.com/video',
    ]));
    Recommended::create(globalSearchText('Recommended'));
    RandomActsOfKindness::create(globalSearchText('Random Acts'));
    BrandGuideline::create(globalSearchText('Brand Guideline'));
    $package = Package::create([
        'name' => 'Package ZXQSEARCH',
        'link' => 'package-zxqsearch',
        'heading' => 'Package heading',
        'description' => 'Package body copy',
        'image' => '',
        'discount' => 0,
        'price' => '0',
        'upfront' => '0',
        'category_name' => 'managed-it',
        'priority' => 1,
        'status' => 1,
    ]);

    $response = $this->get(route('search', ['search' => 'ZXQSEARCH']))
        ->assertSuccessful();

    foreach ([
        'Blog', 'Page', 'News', 'Case Study', 'Service', 'Press Release',
        'Radio Show', 'Event', 'Media Resource', 'Video', 'Recommended',
        'Random Acts', 'Brand Guideline', 'Package',
    ] as $type) {
        $response->assertSee($type.' ZXQSEARCH');
    }

    $response->assertSee(route('news.detail', 'news-zxqsearch'), false);
    $response->assertSee(route('service.detail', 'service-zxqsearch'), false);
    $response->assertSee(route('jmor-shows.detail', 'radio-show-zxqsearch'), false);
    $response->assertSee(route('single.package', $package->id), false);
});

test('exact title matches rank above newer date matches', function () {
    Blog::create(array_merge(globalSearchText('Page Management Blog'), [
        'name' => 'Page Management Blog',
        'link' => 'blog/page-management-blog',
        'published' => '2025-01-01 00:00:00',
    ]));
    Page::create(array_merge(globalSearchText('Page Management'), [
        'name' => 'Page Management',
        'link' => 'page-management',
        'priority' => 1,
        'menu_location' => 1,
    ]));

    $results = app(SearchService::class)->searchContent('Page Management');

    expect($results[0]['title'])->toBe('Page Management');
});

test('pages rank above other types when title match quality is equal', function () {
    Blog::create(array_merge(globalSearchText('Management Blog'), [
        'name' => 'Management Blog',
        'link' => 'blog/management-blog',
        'published' => '2025-01-01 00:00:00',
    ]));
    Page::create(array_merge(globalSearchText('Management Page'), [
        'name' => 'Management Page',
        'link' => 'management-page',
        'priority' => 1,
        'menu_location' => 1,
    ]));

    $results = app(SearchService::class)->searchContent('Management');

    expect($results[0]['title'])->toBe('Management Page');
});

test('global search matches body text as well as titles', function () {
    Blog::create(array_merge(globalSearchText('Unrelated Article'), [
        'name' => 'Unrelated Article',
        'description' => '<p>A body that mentions ZXQBODYTEXT.</p>',
    ]));

    $this->get(route('search', ['search' => 'ZXQBODYTEXT']))
        ->assertSuccessful()
        ->assertSee('Unrelated Article');
});

test('global search excludes scheduled content', function () {
    Blog::create(array_merge(globalSearchText('Scheduled Article'), [
        'name' => 'Scheduled Article',
        'link' => 'blog/scheduled-article',
        'published' => '2030-01-01 00:00:00',
    ]));

    $this->get(route('search', ['search' => 'ZXQSEARCH']))
        ->assertSuccessful()
        ->assertDontSee('Scheduled Article');
});

test('the global header provides search on mobile', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('id="mobile-site-search"', false);
});
