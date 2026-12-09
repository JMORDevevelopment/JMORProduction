<?php

use Illuminate\Support\Facades\DB;

const TECH_TALK_SHOW_MIGRATION = '2026_12_04_114412_restore_tech_talk_show_menu_consolidation.php';

function runTechTalkShowConsolidationMigration(): void
{
    $migration = include database_path('migrations/'.TECH_TALK_SHOW_MIGRATION);
    $migration->up();
}

function seedCastMenuFixture(): void
{
    $resources = DB::table('menu')
        ->where('parent_id', 0)
        ->where(function ($query) {
            $query->where('title', 'Resources')->orWhere('url', 'social');
        })
        ->first();

    if (! $resources) {
        $resourcesId = DB::table('menu')->insertGetId([
            'parent_id' => 0,
            'title' => 'Resources',
            'url' => 'social',
            'position' => 6,
            'group_id' => 1,
            'menu_type' => 'Pages',
            'page_id' => 0,
        ]);
    } else {
        $resourcesId = (int) $resources->id;
    }

    DB::table('menu')
        ->where('title', 'JMOR Tech Talk Cast')
        ->delete();

    DB::table('menu')->insert([
        'parent_id' => $resourcesId,
        'title' => 'JMOR Tech Talk Cast',
        'url' => 'jmor-tech-talk-show',
        'position' => 10,
        'group_id' => 1,
        'menu_type' => '',
        'page_id' => 0,
    ]);
}

test('migration removes the JMOR Tech Talk Cast menu label', function () {
    seedCastMenuFixture();
    runTechTalkShowConsolidationMigration();

    expect(DB::table('menu')->where('title', 'JMOR Tech Talk Cast')->count())->toBe(0);
});

test('migration keeps a single JMOR Tech Talk Show entry under JMOR Shows', function () {
    seedCastMenuFixture();
    runTechTalkShowConsolidationMigration();
    runTechTalkShowConsolidationMigration();

    $shows = DB::table('menu')
        ->where('title', 'JMOR Tech Talk Show')
        ->get();

    expect($shows)->toHaveCount(1);
    expect($shows->first()->url)->toBe('category-jmor-shows/jmor-tech-talk-show');

    $parent = DB::table('menu')
        ->where('id', $shows->first()->parent_id)
        ->first();

    expect($parent)->not->toBeNull();
    expect($parent->title)->toBe('JMOR Shows');
});

test('migration ensures the show category exists for the redirect destination', function () {
    DB::table('category_radio_show')->where('link', 'jmor-tech-talk-show')->delete();

    runTechTalkShowConsolidationMigration();

    $category = DB::table('category_radio_show')
        ->where('link', 'jmor-tech-talk-show')
        ->first();

    expect($category)->not->toBeNull();
    expect($category->title)->toBe('JMOR Tech Talk Show');
});

test('legacy tech talk urls still permanently redirect to the show category', function () {
    seedCastMenuFixture();
    runTechTalkShowConsolidationMigration();

    $this->get('/jmor-tech-talk-cast')
        ->assertStatus(301)
        ->assertRedirect('/category-jmor-shows/jmor-tech-talk-show');

    $this->get('/jmor-tech-talk-show')
        ->assertStatus(301)
        ->assertRedirect('/category-jmor-shows/jmor-tech-talk-show');
});

test('navigation no longer surfaces the Cast label and links to the show category', function () {
    seedCastMenuFixture();
    runTechTalkShowConsolidationMigration();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('JMOR Tech Talk Cast');
    expect($html)->toContain('JMOR Tech Talk Show');
    expect($html)->toContain('/category-jmor-shows/jmor-tech-talk-show');
});
