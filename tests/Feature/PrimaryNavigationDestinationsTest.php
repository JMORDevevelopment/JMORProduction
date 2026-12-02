<?php

use Illuminate\Support\Facades\DB;

const PRIMARY_NAV_DESTINATIONS_MIGRATION = '2026_12_02_183923_restore_primary_navigation_destinations.php';

function seedPrimaryNavMenuFixtures(): void
{
    $weServe = DB::table('menu')
        ->where('parent_id', 0)
        ->where(function ($query) {
            $query->where('title', 'We Serve')->orWhere('url', 'we-serve');
        })
        ->first();

    if (! $weServe) {
        DB::table('menu')->insert([
            'parent_id' => 0,
            'title' => 'We Serve',
            'url' => 'we-serve',
            'position' => 3,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    }

    $solutions = DB::table('menu')
        ->where('parent_id', 0)
        ->where(function ($query) {
            $query->where('title', 'Solutions')->orWhere('url', 'solutions');
        })
        ->first();

    if (! $solutions) {
        DB::table('menu')->insert([
            'parent_id' => 0,
            'title' => 'Solutions',
            'url' => '',
            'position' => 4,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    }

    $weServeId = (int) DB::table('menu')
        ->where('parent_id', 0)
        ->where(function ($query) {
            $query->where('title', 'We Serve')->orWhere('url', 'we-serve');
        })
        ->value('id');

    $ai = DB::table('menu')
        ->where('url', 'ai')
        ->where('parent_id', '>', 0)
        ->first();

    if (! $ai && $weServeId > 0) {
        DB::table('menu')->insert([
            'parent_id' => $weServeId,
            'title' => 'Ai',
            'url' => 'ai',
            'position' => 1,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    }
}

function runPrimaryNavDestinationsMigration(): void
{
    seedPrimaryNavMenuFixtures();

    $migration = include database_path('migrations/'.PRIMARY_NAV_DESTINATIONS_MIGRATION);
    $migration->up();
}

test('we-serve returns 200 with real page content', function () {
    $response = $this->get('/we-serve');

    $response->assertOk();
    $response->assertSee('We Serve');
    $response->assertSee('/attorneys-law-firms', false);
    $response->assertDontSee('Coming Soon');
});

test('solutions returns 200 with real page content instead of coming soon', function () {
    runPrimaryNavDestinationsMigration();

    $response = $this->get('/solutions');

    $response->assertOk();
    $response->assertSee('Solutions');
    $response->assertSee('/network-cyber-security-internet-safety', false);
    $response->assertDontSee('Coming Soon');
});

test('we-serve page has non-empty description after the navigation migration', function () {
    runPrimaryNavDestinationsMigration();

    $page = DB::table('pages')->where('link', 'we-serve')->first();

    expect($page)->not->toBeNull();
    expect(trim((string) $page->description))->not->toBe('');
});

test('solutions page exists with non-empty description after the navigation migration', function () {
    runPrimaryNavDestinationsMigration();

    $page = DB::table('pages')->where('link', 'solutions')->first();

    expect($page)->not->toBeNull();
    expect(trim((string) $page->description))->not->toBe('');
});

test('solutions menu entry has url set to solutions after the navigation migration', function () {
    runPrimaryNavDestinationsMigration();

    $menu = DB::table('menu')
        ->where('title', 'Solutions')
        ->where('parent_id', 0)
        ->first();

    expect($menu)->not->toBeNull();
    expect($menu->url)->toBe('solutions');
    expect((int) $menu->page_id)->toBeGreaterThan(0);
});

test('we-serve menu entry points at the we-serve page after the navigation migration', function () {
    runPrimaryNavDestinationsMigration();

    $menu = DB::table('menu')
        ->where('title', 'We Serve')
        ->where('parent_id', 0)
        ->first();

    expect($menu)->not->toBeNull();
    expect($menu->url)->toBe('we-serve');
    expect((int) $menu->page_id)->toBeGreaterThan(0);
});

test('ai child menu entry no longer points at the broken bare ai url', function () {
    runPrimaryNavDestinationsMigration();

    $broken = DB::table('menu')
        ->where('url', 'ai')
        ->where('parent_id', '>', 0)
        ->first();

    expect($broken)->toBeNull();

    $ai = DB::table('menu')
        ->where('title', 'AI Solutions')
        ->where('parent_id', '>', 0)
        ->first();

    expect($ai)->not->toBeNull();
    expect($ai->url)->toBe('ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond');
});
