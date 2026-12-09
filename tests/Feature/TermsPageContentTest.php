<?php

use App\Support\TermsPageContentFix;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
});

test('terms content fix rebuilds word-pasted markup into formatted html', function () {
    $bad = <<<'HTML'
<p class="MsoNormal"><span style="mso-tab-count: 1;">           </span>Welcome to The JMOR Connection, Inc.</p>
<p class="MsoNormal"><span style="mso-tab-count: 1;">           </span>License You must not: Republish material from http://ourprintconnection.com</p>
<p class="MsoNormal"><span style="mso-tab-count: 1;">           </span>contact clienservices@ourprintconnection.com for linking approval</p>
HTML;

    DB::table('pages')->insert([
        'link' => 'terms-and-conditions',
        'name' => 'Terms and Conditions',
        'priority' => 0,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => $bad,
        'image' => '',
        'form_id' => 0,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);

    TermsPageContentFix::apply();

    $fixed = DB::table('pages')->where('link', 'terms-and-conditions')->value('description');

    expect($fixed)
        ->not->toContain('MsoNormal')
        ->not->toContain('mso-tab-count')
        ->not->toContain('ourprintconnection.com')
        ->toContain('jmor.com');
});

test('terms content fix is a no-op on already clean content', function () {
    $clean = '<p>Welcome to The JMOR Connection, Inc.</p>';

    DB::table('pages')->insert([
        'link' => 'terms-and-conditions',
        'name' => 'Terms and Conditions',
        'priority' => 0,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => $clean,
        'image' => '',
        'form_id' => 0,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);

    TermsPageContentFix::apply();

    expect(DB::table('pages')->where('link', 'terms-and-conditions')->value('description'))
        ->toBe($clean);
});

test('terms page renders with section headings and lists', function () {
    $bad = <<<'HTML'
<p class="MsoNormal"><span style="mso-tab-count: 1;">           </span>Introduction paragraph about terms.</p>
<p class="MsoNormal"><span style="mso-tab-count: 1;">           </span>License You must not: Republish material from http://ourprintconnection.com Sell material</p>
HTML;

    DB::table('pages')->insert([
        'link' => 'terms-and-conditions',
        'name' => 'Terms and Conditions',
        'priority' => 0,
        'slider_status' => 0,
        'menu_location' => 0,
        'description' => $bad,
        'image' => '',
        'form_id' => 0,
        'meta_title' => '',
        'meta_keywords' => '',
        'meta_description' => '',
        'menu_status' => 0,
    ]);

    TermsPageContentFix::apply();

    $html = $this->get(route('terms'))->assertSuccessful()->getContent();

    expect($html)
        ->not->toContain('MsoNormal')
        ->not->toContain('mso-tab-count')
        ->toContain('<strong>License</strong>');
});
