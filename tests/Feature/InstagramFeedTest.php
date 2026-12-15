<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();

    config([
        'services.instagram.graph_url' => 'https://graph.facebook.com/v27.0',
        'services.instagram.refresh_url' => 'https://graph.instagram.com/refresh_access_token',
        'services.instagram.user_id' => null,
        'services.instagram.access_token' => null,
        'services.instagram.handle' => 'gosocialjmor',
        'services.instagram.profile_url' => 'https://www.instagram.com/gosocialjmor/',
        'services.instagram.cache_ttl' => 1800,
    ]);
});

function instagramMediaPayload(): array
{
    return [
        'data' => [
            [
                'id' => 'media-1',
                'caption' => 'First approved caption',
                'media_type' => 'IMAGE',
                'media_url' => 'https://cdn.example.test/post-1.jpg',
                'permalink' => 'https://www.instagram.com/p/one/',
                'alt_text' => 'Alt text for the first post',
            ],
            [
                'id' => 'media-2',
                'caption' => 'Second <b>caption</b>',
                'media_type' => 'VIDEO',
                'media_url' => 'https://cdn.example.test/video.mp4',
                'thumbnail_url' => 'https://cdn.example.test/post-2.jpg',
                'permalink' => 'https://www.instagram.com/p/two/',
            ],
            [
                // Malformed entry: no image, so it must not render a blank tile.
                'id' => 'media-3',
                'media_type' => 'IMAGE',
                'permalink' => 'https://www.instagram.com/p/three/',
            ],
        ],
    ];
}

function configureInstagramFeed(): void
{
    config([
        'services.instagram.user_id' => 'ig-user-1',
        'services.instagram.access_token' => 'secret-token',
    ]);
}

test('the homepage falls back to the profile when the feed is not configured', function () {
    Http::fake();

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('View Instagram profile')
        ->assertSee('See the latest posts, tech tips')
        ->assertDontSee('>Post<', false)
        ->assertDontSee('jm-news__insta-grid', false);

    Http::assertNothingSent();
});

test('the configured feed renders real posts with links and accessible alt text', function () {
    configureInstagramFeed();
    Http::fake(['graph.facebook.com/*' => Http::response(instagramMediaPayload(), 200)]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('https://cdn.example.test/post-1.jpg')
        ->toContain('https://www.instagram.com/p/one/')
        ->toContain('alt="Alt text for the first post"')
        // Video posts use their thumbnail and fall back to the caption for alt.
        ->toContain('https://cdn.example.test/post-2.jpg')
        ->toContain('alt="Second caption"')
        ->not->toContain('>Post<')
        ->not->toContain('Second <b>caption</b>');

    expect(substr_count($html, 'class="jm-news__insta-tile"'))->toBe(2);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/ig-user-1/media')
            && $request['access_token'] === 'secret-token'
            && str_contains((string) $request['fields'], 'thumbnail_url')
            && str_contains((string) $request['fields'], 'alt_text');
    });
});

test('the feed is cached between requests', function () {
    configureInstagramFeed();
    Http::fake(['graph.facebook.com/*' => Http::response(instagramMediaPayload(), 200)]);

    $this->get(route('home'))->assertSuccessful();
    $this->get(route('home'))->assertSuccessful();

    Http::assertSentCount(1);
});

test('a rejected feed request renders the fallback instead of an error', function () {
    configureInstagramFeed();
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Invalid OAuth access token'],
        ], 401),
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('See the latest posts, tech tips')
        ->assertDontSee('jm-news__insta-grid', false);
});

test('a failing feed request renders the fallback instead of an error', function () {
    configureInstagramFeed();
    Http::fake(['graph.facebook.com/*' => Http::response('', 500)]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('View Instagram profile')
        ->assertDontSee('jm-news__insta-grid', false);
});

test('the homepage renders the configured handle and never the raw blade expression', function () {
    Http::fake();

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('<span>@gosocialjmor</span>')
        ->not->toContain("{{ config('services.instagram.handle') }}")
        ->not->toContain('services.instagram.handle');
});

test('the instagram card is hidden when no handle is configured', function () {
    Http::fake();
    config([
        'services.instagram.handle' => '',
        'services.instagram.profile_url' => '',
    ]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->not->toContain('jm-news__insta')
        ->not->toContain('View Instagram profile')
        ->not->toContain('services.instagram.handle');
});

test('the instagram check command reports a missing configuration', function () {
    $this->artisan('instagram:check')
        ->expectsOutputToContain('Instagram feed is not configured')
        ->assertSuccessful();
});

test('the instagram check command prints the account and the newest posts', function () {
    configureInstagramFeed();
    Http::fake([
        'graph.facebook.com/v27.0/me*' => Http::response(['id' => 'ig-user-1', 'username' => 'gosocialjmor']),
        'graph.facebook.com/v27.0/ig-user-1/media*' => Http::response(instagramMediaPayload(), 200),
    ]);

    $this->artisan('instagram:check')
        ->expectsOutputToContain('Connected as @gosocialjmor')
        ->expectsOutputToContain('https://www.instagram.com/p/one/')
        ->assertSuccessful();
});

test('the instagram check command reports the meta error code when the token is rejected', function () {
    configureInstagramFeed();
    Http::fake([
        'graph.facebook.com/v27.0/me*' => Http::response([
            'error' => ['message' => 'Invalid OAuth access token', 'code' => 190],
        ], 401),
    ]);

    $this->artisan('instagram:check')
        ->expectsOutputToContain('code 190')
        ->assertFailed();
});

test('the refresh command stores the new token in the cache', function () {
    config(['services.instagram.access_token' => 'short-lived-token']);
    Http::fake([
        'graph.instagram.com/refresh_access_token*' => Http::response([
            'access_token' => 'fresh-long-lived-token',
            'token_type' => 'bearer',
            'expires_in' => 5183944,
        ], 200),
    ]);

    $this->artisan('instagram:refresh-token')
        ->expectsOutputToContain('Instagram token refreshed')
        ->assertSuccessful();

    $stored = Cache::get('instagram:long_lived_token');
    expect($stored['access_token'])->toBe('fresh-long-lived-token')
        ->and($stored['expires_at'])->toBeInt();

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'refresh_access_token')
            && $request['grant_type'] === 'ig_refresh_token'
            && $request['access_token'] === 'short-lived-token';
    });
});

test('the feed uses the refreshed token stored in the cache', function () {
    configureInstagramFeed();
    Cache::forever('instagram:long_lived_token', [
        'access_token' => 'cached-token',
        'expires_at' => now()->addDays(30)->timestamp,
    ]);
    Http::fake(['graph.facebook.com/*' => Http::response(instagramMediaPayload(), 200)]);

    $this->get(route('home'))->assertSuccessful();

    Http::assertSent(fn ($request) => $request['access_token'] === 'cached-token');
});

test('a failed token refresh keeps the existing token and returns a failure', function () {
    config(['services.instagram.access_token' => 'expired-token']);
    Http::fake([
        'graph.instagram.com/refresh_access_token*' => Http::response([
            'error' => ['message' => 'Error validating access token', 'code' => 190],
        ], 400),
    ]);

    $this->artisan('instagram:refresh-token')
        ->expectsOutputToContain('code 190')
        ->assertFailed();

    expect(Cache::get('instagram:long_lived_token'))->toBeNull();
});
