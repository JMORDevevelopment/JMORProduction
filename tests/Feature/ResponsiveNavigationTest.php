<?php

use Illuminate\Support\Facades\DB;

const RESOURCES_NAV_MIGRATION = '2026_12_02_194900_restore_resources_nav_label.php';
const RESOURCES_MENU_CHILDREN_MIGRATION = '2026_12_04_114410_restore_resources_menu_children.php';

function runResourcesNavMigration(): void
{
    $migration = include database_path('migrations/'.RESOURCES_NAV_MIGRATION);
    $migration->up();
}

function runResourcesMenuChildrenMigration(): void
{
    $migration = include database_path('migrations/'.RESOURCES_MENU_CHILDREN_MIGRATION);
    $migration->up();
}

function seedPrimaryNavLabelsFixture(): void
{
    $ensure = function (string $title, string $url, int $position): void {
        $exists = DB::table('menu')
            ->where('parent_id', 0)
            ->where(function ($query) use ($title, $url) {
                $query->where('title', $title)->orWhere('url', $url);
            })
            ->exists();

        if (! $exists) {
            DB::table('menu')->insert([
                'parent_id' => 0,
                'title' => $title,
                'url' => $url,
                'position' => $position,
                'group_id' => 1,
                'menu_type' => 'Pages',
                'page_id' => 0,
            ]);
        }
    };

    $ensure('Social', '', 6);
    $ensure('Media Relations', 'media-resources', 9);
}

function desktopNavMarkup(): string
{
    $html = $this->get('/')->assertOk()->getContent();

    expect(preg_match('/<nav class="jm-header__nav[\s\S]*?<\/nav>/', $html, $nav) ?: 0)->toBe(1);

    return $nav[0];
}

test('primary nav stays on one line without clipping long labels', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    expect(preg_match('/\.jm-header__navlist\s*\{[^}]+\}/', $css, $m) ?: 0)->toBe(1);
    expect($m[0])->toContain('flex-wrap: nowrap')->toContain('overflow: visible');

    expect(preg_match('/\.jm-header__nav\s*\{[^}]+\}/', $css, $nav) ?: 0)->toBe(1);
    expect($nav[0])->toContain('overflow: visible');

    expect(preg_match('/\.jm-header__top\s*\{[^}]+\}/', $css, $row) ?: 0)->toBe(1);
    expect($row[0])->toContain('overflow: visible');
});

test('header uses a two-row layout so the nav gets full width', function () {
    $header = file_get_contents(resource_path('views/components/header.blade.php'));
    $css = file_get_contents(resource_path('css/custom.css'));

    expect($header)->toContain('jm-header__top');
    expect(preg_match('/jm-header__top[\s\S]*jm-header__nav/', $header) ?: 0)->toBe(1);
    expect($css)->toContain('.jm-header__top');
    expect($css)->toContain('border-top: 1px solid var(--jm-border)');
});

test('mid-size desktops tighten nav spacing and keep search visible', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    expect(preg_match('/@media \(max-width: 1199\.98px\)\s*\{[\s\S]*?\.jm-nav-link[\s\S]*?\}/', $css, $m) ?: 0)->toBe(1);
    expect($m[0])->toContain('font-size: 12.5px');

    expect(preg_match('/@media \(max-width: 1199\.98px\)\s*\{[\s\S]*?\.jm-header__search input[\s\S]*?\}/', $css, $search) ?: 0)->toBe(1);
    expect($search[0])->toContain('width: 48px');
});

test('reach out today sits to the right of a wide search in the top row', function () {
    $header = file_get_contents(resource_path('views/components/header.blade.php'));
    $css = file_get_contents(resource_path('css/custom.css'));

    $searchPos = strpos($header, 'jm-header__search');
    $ctaPos = strpos($header, 'jm-header__cta-btn');

    expect($searchPos)->not->toBeFalse();
    expect($ctaPos)->not->toBeFalse();
    expect($ctaPos)->toBeGreaterThan($searchPos);

    expect(preg_match_all('/\.jm-header__search input\s*\{[^}]+\}/', $css, $all) ?: 0)->toBeGreaterThan(0);
    expect(collect($all[0])->first(fn ($block) => str_contains($block, 'width: 160px')))->not->toBeNull();
});

test('search icon button stays centered in the header form', function () {
    $css = file_get_contents(resource_path('css/custom.css'));

    expect(preg_match('/\.jm-header__search button\s*\{[^}]+\}/', $css, $m) ?: 0)->toBe(1);
    expect($m[0])->toContain('display: flex')
        ->toContain('align-items: center')
        ->toContain('justify-content: center');

    expect(preg_match('/\.jm-header__search button i\s*\{[^}]+\}/', $css, $icon) ?: 0)->toBe(1);
    expect($icon[0])->toContain('line-height: 1');
});

test('header search is available from the desktop nav breakpoint', function () {
    $header = file_get_contents(resource_path('views/components/header.blade.php'));

    expect($header)->toContain('jm-header__search d-none d-lg-flex');
    expect($header)->not->toContain('jm-header__search d-none d-xl-flex');
    expect($header)->toContain('nav class="jm-header__nav d-none d-lg-flex"');
    expect($header)->toContain('jm-header__toggle d-lg-none');
});

test('migration restores the Resources label and social destination', function () {
    seedPrimaryNavLabelsFixture();
    runResourcesNavMigration();

    $resources = DB::table('menu')
        ->where('parent_id', 0)
        ->where('title', 'Resources')
        ->get();

    expect($resources)->toHaveCount(1);
    expect($resources->first()->url)->toBe('social');

    expect(DB::table('menu')->where('parent_id', 0)->where('title', 'Social')->count())->toBe(0);
});

test('migration is idempotent when Resources is already present', function () {
    seedPrimaryNavLabelsFixture();
    runResourcesNavMigration();
    runResourcesNavMigration();

    expect(DB::table('menu')->where('parent_id', 0)->where('title', 'Resources')->count())->toBe(1);
    expect(DB::table('menu')->where('parent_id', 0)->where('title', 'Social')->count())->toBe(0);
});

test('primary navigation shows Resources and Media Relations on key pages', function () {
    seedPrimaryNavLabelsFixture();
    runResourcesNavMigration();

    foreach (['/', '/contact', '/blog'] as $path) {
        $html = $this->get($path)->assertOk()->getContent();

        expect(preg_match('/<nav class="jm-header__nav[\s\S]*?<\/nav>/', $html, $nav) ?: 0)->toBe(1);
        expect($nav[0])->toContain('Resources')->toContain('Media Relations');
        expect($nav[0])->toContain('jm-header__navlist');
    }
});

test('resources is a dropdown of its existing orphaned menu children', function () {
    seedPrimaryNavLabelsFixture();
    runResourcesNavMigration();

    DB::table('menu')->insert([
        'parent_id' => 8,
        'title' => 'Case studies',
        'url' => 'case-studies',
        'position' => 6,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    runResourcesMenuChildrenMigration();

    $resources = DB::table('menu')
        ->where('parent_id', 0)
        ->where('title', 'Resources')
        ->first();

    expect($resources)->not->toBeNull();
    expect($resources->url)->toBe('blog');
    expect((int) $resources->id)->not->toBe(8);

    $childTitles = DB::table('menu')
        ->where('parent_id', $resources->id)
        ->pluck('title')
        ->all();

    expect($childTitles)->toContain('Case studies');
});

test('resources megamenu see-all points at the blog, not the coming soon stub', function () {
    seedPrimaryNavLabelsFixture();
    runResourcesNavMigration();

    DB::table('menu')->insert([
        'parent_id' => 8,
        'title' => 'Case studies',
        'url' => 'case-studies',
        'position' => 6,
        'group_id' => 1,
        'menu_type' => 'Pages',
        'page_id' => 0,
    ]);

    runResourcesMenuChildrenMigration();

    $page = $this->get('/')->assertOk()->getContent();
    preg_match('/<nav class="jm-header__nav[\s\S]*?<\/nav>/', $page, $match);

    expect($match[0])->not->toContain('href="'.url('').'"');

    preg_match('/<a[^>]*href="([^"]*)"[^>]*>\s*Resources/', $match[0], $heading);
    expect($heading)->toBeEmpty();

    $resourcesId = DB::table('menu')
        ->where('parent_id', 0)
        ->where('title', 'Resources')
        ->value('id');

    expect($resourcesId)->not->toBeNull();

    $childCount = DB::table('menu')->where('parent_id', $resourcesId)->count();
    expect($childCount)->toBeGreaterThan(0);

    preg_match(
        '/<div class="jm-megamenu" data-megamenu="'.$resourcesId.'">[\s\S]*?<a href="([^"]*)" class="jm-megamenu__all"/',
        $page,
        $seeAll
    );
    expect($seeAll[1] ?? '')->toBe(route('blog'));
    expect($seeAll[1] ?? '')->not->toContain('/social');
});
