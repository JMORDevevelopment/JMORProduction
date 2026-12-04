<?php

use App\Mail\TalkShowRevision;
use App\Models\Page;
use App\Models\TalkShow;

beforeEach(function () {
    foreach (['about-us', 'our-mission', 'why-choose-jmor'] as $link) {
        Page::create([
            'name' => $link,
            'link' => $link,
            'priority' => 0,
            'slider_status' => 0,
            'menu_location' => 0,
            'description' => '<p>Page copy</p>',
            'image' => '',
            'form_id' => 0,
            'menu_status' => 0,
            'meta_title' => '',
            'meta_keywords' => '',
            'meta_description' => '',
        ]);
    }
});

test('the site footer does not carry unauthorized third party attribution', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('&copy; The JMOR Connection, Inc.', false)
        ->assertDontSee('Neighborhood Publications')
        ->assertDontSee('Proudly Designed')
        ->assertDontSee('Give your Business a Voice')
        ->assertDontSee('orbitalmediahub.com');
});

test('no public page shows the unauthorized design attribution', function (string $route) {
    $this->get(route($route))
        ->assertSuccessful()
        ->assertDontSee('Neighborhood Publications')
        ->assertDontSee('Proudly Designed')
        ->assertDontSee('orbitalmediahub.com');
})->with([
    'home',
    'about-us',
    'why-choose-jmor',
    'our-mission',
    'testimonials',
    'contact',
    'blog',
    'sitemap',
]);

test('talk show revision email uses jmor attribution only', function () {
    $applicant = TalkShow::create([
        'name' => 'Ada',
        'last_name' => 'Lovelace',
        'company_name' => 'Analytical Co',
        'phone' => '555-0100',
        'email' => 'guest@example.com',
        'bio' => 'Original bio',
        'work_name' => 'Engineer',
        'work_detail' => 'Computing',
        'weblink' => 'https://example.com',
        'interview' => 'Original pitch',
        'ip' => '127.0.0.1',
        'date_time' => '2026-10-01 10:00:00',
        'status' => 0,
    ]);

    $html = (new TalkShowRevision($applicant, 'Revision body'))->render();

    expect($html)
        ->toContain('The JMOR Connection, Inc.')
        ->not->toContain('Neighborhood Publications')
        ->not->toContain('Proudly Designed')
        ->not->toContain('Give your Business a Voice')
        ->not->toContain('orbitalmediahub.com');
});
