<?php

use App\Filament\Admin\Forms\AdminFormLayout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

// ─── Shared layout component ──────────────────────────────────────────

test('admin form layout wraps main and side columns in the shared wrapper', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    expect($layout)->toBeInstanceOf(Group::class)
        ->and($layout->getExtraAttributes())->toHaveKey('class', 'admin-form');
});

test('admin form layout keeps the main and side columns as separate groups', function () {
    $layout = AdminFormLayout::make(
        main: [AdminFormLayout::card('Content', [])],
        side: [AdminFormLayout::card('Publish', [])],
    );

    $columns = collect($layout->getDefaultChildComponents());

    expect($columns)->toHaveCount(2)
        ->and($columns[0]->getExtraAttributes())->toHaveKey('class', 'admin-form__main')
        ->and($columns[1]->getExtraAttributes())->toHaveKey('class', 'admin-form__side');
});

test('admin form layout cards are sections carrying the shared card class', function () {
    $card = AdminFormLayout::card('SEO Settings', []);

    expect($card)->toBeInstanceOf(Section::class)
        ->and($card->getExtraAttributes())->toHaveKey('class', 'admin-form__card')
        ->and($card->getHeading())->toBe('SEO Settings');
});

// ─── Shared stylesheet ────────────────────────────────────────────────

test('admin form stylesheet is imported by the admin theme', function () {
    $theme = file_get_contents(resource_path('css/filament/admin/theme.css'));

    expect($theme)->toContain("@import './forms.css';");
});

test('admin form stylesheet defines the design tokens in one place', function () {
    $css = file_get_contents(resource_path('css/filament/admin/forms.css'));

    foreach ([
        '--af-page-bg',
        '--af-card',
        '--af-primary',
        '--af-navy',
        '--af-border',
        '--af-error',
        '--af-radius-card',
        '--af-radius-control',
    ] as $token) {
        expect($css)->toContain("{$token}:");
    }
});
