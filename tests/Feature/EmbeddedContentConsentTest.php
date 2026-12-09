<?php

use App\Support\RichText;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
});

/*
|--------------------------------------------------------------------------
| ISSUE 006 — Missing embedded content + cookie-consent auto-load
|--------------------------------------------------------------------------
*/

test('rich text allows consent-gated youtube iframes but strips live src and scripts', function () {
    $dirty = '<p>Watch</p>'
        .'<iframe width="560" height="314" src="https://www.youtube.com/embed/VZ3gZACXylc" '
        .'title="YouTube video" allowfullscreen></iframe>'
        .'<script>alert(1)</script>';

    $clean = (string) RichText::sanitize($dirty);

    expect($clean)->toContain('<iframe');
    expect($clean)->toContain('data-optional-embed');
    expect($clean)->toContain('data-embed-src="https://www.youtube.com/embed/VZ3gZACXylc"');
    // Live src must be gone; data-embed-src still holds the URL for consent JS.
    expect($clean)->not->toMatch('/<iframe[^>]*\ssrc=/i');
    expect($clean)->not->toContain('<script');
});

test('rich text auto-gates google maps and vimeo embeds without a live src', function () {
    $maps = (string) RichText::sanitize(
        '<iframe src="https://www.google.com/maps?q=Franklin%20Lakes&output=embed" title="Map"></iframe>'
    );
    $vimeo = (string) RichText::sanitize(
        '<iframe src="https://player.vimeo.com/video/12345" title="Vimeo"></iframe>'
    );

    foreach ([$maps, $vimeo] as $clean) {
        expect($clean)->toContain('data-optional-embed');
        expect($clean)->toContain('data-embed-src=');
        expect($clean)->not->toMatch('/<iframe[^>]*\ssrc=/i');
    }
});

test('rich text leaves non-embed iframes without consent attributes alone and still strips event handlers', function () {
    $clean = (string) RichText::sanitize(
        '<iframe src="https://example.com/frame" onerror="alert(1)"></iframe>'
    );

    expect($clean)->not->toContain('onerror');
    expect($clean)->not->toContain('data-optional-embed');
});

test('rich text keeps already-gated markup from the restored blog posts intact', function () {
    $gated = '<iframe width="560" height="314" allowfullscreen="allowfullscreen" '
        .'data-optional-embed data-embed-src="https://www.youtube.com/embed/QkDdN9r4TJc" '
        .'data-embed-title="Embedded video"></iframe>';

    $clean = (string) RichText::sanitize($gated);

    expect($clean)->toContain('data-optional-embed');
    expect($clean)->toContain('data-embed-src="https://www.youtube.com/embed/QkDdN9r4TJc"');
    expect($clean)->not->toMatch('/<iframe[^>]*\ssrc=/i');
});

test('the six embedded production blog posts are restored with gated players', function () {
    $links = [
        'blog/history-of-water-heaters',
        'blog/introduction-to-robotic-arm',
        'blog/how-robotics-process-automation-can-increase-your-profits',
        'blog/guide-to-automatic-speech-recognition-model',
        'blog/how-to-program-a-robotic-arm',
        'blog/apple-iphone-15-pro-max-personal-review',
    ];

    foreach ($links as $link) {
        $row = DB::table('blog')->where('link', $link)->first();

        expect($row, $link)->not->toBeNull();
        expect((string) $row->description, $link)
            ->toContain('data-optional-embed')
            ->toContain('youtube.com/embed')
            ->not->toMatch('/<iframe[^>]*\ssrc=/i');
    }
});

test('restored blog detail pages render gated embeds with no live youtube src', function () {
    $html = $this->get(route('blog.detail', 'history-of-water-heaters'))
        ->assertSuccessful()
        ->getContent();

    expect($html)
        ->toContain('data-optional-embed')
        ->toContain('youtube.com/embed')
        ->not->toMatch('/<iframe[^>]*\ssrc="https:\/\/www\.youtube\.com/i');
});

test('home and contact keep embeds blocked in markup until consent is granted', function () {
    $home = $this->get(route('home'))->assertSuccessful()->getContent();
    $contact = $this->get(route('contact'))->assertSuccessful()->getContent();

    // No live third-party src before the visitor accepts optional cookies.
    expect($home)->toMatch('/<iframe[^>]*data-optional-embed[^>]*>/i');
    expect($home)->not->toMatch('/<iframe[^>]*\ssrc="https:\/\/www\.youtube\.com/i');
    expect($contact)->not->toMatch('/<iframe[^>]*\ssrc="https:\/\/www\.google\.com\/maps/i');
});

test('accepting cookie consent auto-loads embeds without a second embed click', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    // Accept All must write optional:true and re-apply consent in the same handler.
    expect($html)
        ->toContain('data-jm-cookie-accept')
        ->toContain('writeConsent({ decided: true, optional: true, essential: true })')
        ->toContain('function applyConsent');

    // The accept path calls applyConsent via writeConsent — no separate "Embed" click.
    $acceptHandler = 'writeConsent({ decided: true, optional: true, essential: true })';
    expect($html)->toContain($acceptHandler);

    // applyConsent restores src from data-src / data-embed-src when optional is true.
    expect($html)
        ->toContain("el.setAttribute('src', src)")
        ->toContain('consent.optional === true');
});

test('rejecting optional cookies keeps embeds blocked', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('writeConsent({ decided: true, optional: false, essential: true })')
        ->toContain('applyConsent({ optional: false })');
});

test('returning visitors with optional consent already granted load embeds on page view', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    // On DOM ready, an existing optional:true decision applies consent immediately.
    expect($html)
        ->toContain('if (consent && consent.optional === true)')
        ->toContain('applyConsent(consent)');
});

test('cookie consent script runs after page content so embeds are gated before paint', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    $contentPos = strpos($html, 'jm-news__video-frame') ?: strpos($html, 'data-optional-embed');
    $consentPos = strpos($html, 'id="jm-cookie-consent"');

    expect($contentPos)->not->toBeFalse();
    expect($consentPos)->not->toBeFalse();
    expect($consentPos)->toBeGreaterThan($contentPos);
});
