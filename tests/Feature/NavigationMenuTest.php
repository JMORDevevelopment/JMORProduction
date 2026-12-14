<?php

use App\Models\Menu;
use App\Models\Page;
use App\Models\Testimonial;

function seedMenuTree(): void
{
    $parent = Menu::create([
        'parent_id' => 0,
        'title' => 'About Us',
        'url' => 'about-us',
        'position' => 1,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    Menu::create([
        'parent_id' => $parent->id,
        'title' => 'We Serve',
        'url' => 'we-serve',
        'position' => 1,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    $media = Menu::create([
        'parent_id' => $parent->id,
        'title' => 'Media',
        'url' => 'media',
        'position' => 2,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    Menu::create([
        'parent_id' => $media->id,
        'title' => 'Testimonials',
        'url' => 'testimonials',
        'position' => 1,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);
}

function seedContentPages(): void
{
    Page::create([
        'link' => 'about-us',
        'name' => 'About Us',
        'priority' => 1,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => '<p>About page</p>',
        'image' => '',
        'meta_title' => 'About Us',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);

    Page::create([
        'link' => 'we-serve',
        'name' => 'We Serve',
        'priority' => 2,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => '<p>We Serve page</p>',
        'image' => '',
        'meta_title' => 'We Serve',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);
}

function desktopNavHtmlFor(string $html): string
{
    preg_match('/<nav class="jm-header__nav[\s\S]*?<\/nav>/', $html, $nav);

    return $nav[0] ?? '';
}

function headerHtmlFor(string $html): string
{
    preg_match('/<header[\s\S]*?<\/header>/', $html, $header);

    return $header[0] ?? '';
}

beforeEach(function () {
    seedMenuTree();
    seedContentPages();
});

test('a menu url matching the current route name does not crash the page', function () {
    $this->get(route('testimonials'))->assertSuccessful();
});

test('a top level menu url matching the current route name does not crash the page', function () {
    $this->get(route('about-us'))
        ->assertSuccessful()
        ->assertSee(route('about-us'), false);
});

test('a child menu url matching the current route name does not crash the page', function () {
    $this->get(route('we-serve'))->assertSuccessful();
});

test('menu urls that do not match the current route fall back to path urls', function () {
    $this->get(route('testimonials'))
        ->assertSuccessful()
        ->assertSee(url('about-us'), false);
});

test('navigation hides links whose page is empty', function () {
    Page::create([
        'link' => 'empty-page',
        'name' => 'Empty Page',
        'priority' => 3,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => '<p>&nbsp;</p>',
        'image' => '',
        'meta_title' => 'Empty Page',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);

    Menu::create([
        'parent_id' => 0,
        'title' => 'Empty Page',
        'url' => 'empty-page',
        'position' => 3,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    $html = $this->get(route('about-us'))->assertSuccessful()->getContent();

    expect(desktopNavHtmlFor($html))->not->toContain('Empty Page');
});

test('navigation hides links to coming soon routes', function () {
    Menu::create([
        'parent_id' => 0,
        'title' => 'Store Placeholder',
        'url' => 'the-jmor-store',
        'position' => 4,
        'group_id' => 1,
        'menu_type' => '',
        'page_id' => 0,
    ]);

    $html = $this->get(route('about-us'))->assertSuccessful()->getContent();

    expect(desktopNavHtmlFor($html))->not->toContain('Store Placeholder');
});

test('navigation hides an empty url without children', function () {
    Menu::create([
        'parent_id' => 0,
        'title' => 'Broken Link',
        'url' => '',
        'position' => 5,
        'group_id' => 1,
        'menu_type' => '',
        'page_id' => 0,
    ]);

    $html = $this->get(route('about-us'))->assertSuccessful()->getContent();

    expect(desktopNavHtmlFor($html))->not->toContain('Broken Link');
});

test('navigation hides testimonials when none are published', function () {
    Testimonial::query()->delete();

    $html = $this->get(route('testimonials'))->assertSuccessful()->getContent();

    expect(headerHtmlFor($html))->not->toContain('href="'.route('testimonials').'"');
});

test('navigation keeps testimonials when a published testimonial exists', function () {
    Testimonial::create([
        'display_name' => 'Jane D.',
        'service_used' => 'Managed IT',
        'message' => 'Great service.',
        'status' => 1,
        'consent_to_publish' => true,
        'verified_at' => now(),
        'published' => now(),
    ]);

    $html = $this->get(route('testimonials'))->assertSuccessful()->getContent();

    expect(headerHtmlFor($html))->toContain('href="'.route('testimonials').'"');
});

test('desktop top level headings with children open dropdowns without navigating', function () {
    $html = $this->get(route('testimonials'))->assertSuccessful()->getContent();

    preg_match('/<nav class="jm-header__nav[\s\S]*?<\/nav>/', $html, $nav);
    $desktopNav = $nav[0] ?? '';

    expect($desktopNav)->toContain('About Us');
    expect(preg_match('/<a\s[^>]*href="[^"]*"[^>]*>\s*About Us/', $desktopNav) ?: 0)->toBe(0);
});

test('mobile top level headings with children get an accordion button', function () {
    $html = $this->get(route('testimonials'))->assertSuccessful()->getContent();

    $aboutId = Menu::query()->where('parent_id', 0)->where('title', 'About Us')->value('id');

    expect($aboutId)->not->toBeNull();
    expect($html)->toContain('jm-mobile-nav__list');
    expect(preg_match('/aria-controls="jmMobileSub-'.$aboutId.'"/', $html) ?: 0)->toBe(1);
    expect(preg_match('/<ul class="jm-mobile-nav__sublist" id="jmMobileSub-'.$aboutId.'" hidden>/', $html) ?: 0)->toBe(1);
    expect(preg_match('/aria-expanded="false"/', $html) ?: 0)->toBe(1);

    preg_match('/<ul class="jm-mobile-nav__sublist" id="jmMobileSub-'.$aboutId.'" hidden>[\s\S]*?<\/ul>/', $html, $sublist);
    $children = $sublist[0] ?? '';

    expect(preg_match('/<a\s[^>]*href="[^"]*"[^>]*>\s*We Serve/', $children) ?: 0)->toBe(1);
    expect(preg_match('/<a\s[^>]*href="[^"]*"[^>]*>\s*Testimonials/', $children) ?: 0)->toBe(1);
});
