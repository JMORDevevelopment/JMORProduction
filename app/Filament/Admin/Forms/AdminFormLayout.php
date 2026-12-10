<?php

namespace App\Filament\Admin\Forms;

use Filament\Schemas\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Alignment;

/**
 * Shared markup for every admin Create / Edit form page.
 *
 * Renders the two-column shell described in the admin form spec: one
 * column below `lg`, three columns from `lg` (1024px) where the main
 * column of stacked white cards spans two of them and the narrow
 * "Publish" side card spans the third. The shell is wrapped in the
 * `.admin-form` hook that resources/css/filament/admin/forms.css scopes
 * its styles to, so each resource only declares which components go in
 * which card.
 *
 * The grid itself is Filament's own responsive grid: `columns()` drives
 * the column count per breakpoint and `columnSpan()` the per-column
 * span, so no breakpoint is hard-coded in CSS.
 */
final class AdminFormLayout
{
    /**
     * @param  array<int, Component>  $main  cards stacked in the two-of-three column
     * @param  array<int, Component>  $side  cards in the one-of-three sticky column
     */
    public static function make(array $main, array $side = []): Group
    {
        $mainColumn = Group::make($main)
            ->extraAttributes(['class' => 'admin-form__main']);

        // With no side column the main group has to cover the whole row,
        // otherwise the third grid column would stay empty.
        $mainColumn->columnSpan($side === [] ? ['default' => 'full'] : ['default' => 1, 'lg' => 2]);

        return Group::make([
            $mainColumn,
            Group::make($side)
                ->columnSpan(['default' => 1, 'lg' => 1])
                ->extraAttributes(['class' => 'admin-form__side']),
        ])
            ->columns(['default' => 1, 'lg' => 3])
            ->extraAttributes(['class' => 'admin-form']);
    }

    /**
     * A white card with a heading, used for both columns.
     *
     * @param  array<int, Component>  $components
     */
    public static function card(string $heading, array $components): Section
    {
        return Section::make($heading)
            ->extraAttributes(['class' => 'admin-form__card'])
            ->schema($components);
    }

    /**
     * Horizontal alignment of the Save / Cancel bar, via Filament's own
     * `BasePage::formActionsAlignment()` configuration.
     */
    public static function formActionsAlignment(): Alignment
    {
        return Alignment::Center;
    }

    /**
     * Whether the Save / Cancel bar floats over the page once it scrolls
     * out of view, via Filament's own `BasePage::stickyFormActions()`.
     */
    public static function formActionsAreSticky(): bool
    {
        return true;
    }
}
