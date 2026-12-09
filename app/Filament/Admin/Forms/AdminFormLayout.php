<?php

namespace App\Filament\Admin\Forms;

use Filament\Schemas\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;

/**
 * Shared markup for every admin Create / Edit form page.
 *
 * Renders the two-column shell described in the admin form spec: a wide
 * main column of stacked white cards plus a narrow "Publish" side card,
 * both wrapped in the `.admin-form` hook that resources/css/filament/admin/
 * forms.css scopes its styles to. Keeping the structure here means each
 * resource only declares which components go in which card.
 */
final class AdminFormLayout
{
    /**
     * @param  array<int, Component>  $main  cards stacked in the ~70% column
     * @param  array<int, Component>  $side  cards in the ~30% sticky column
     */
    public static function make(array $main, array $side = []): Group
    {
        return Group::make([
            Group::make($main)
                ->extraAttributes(['class' => 'admin-form__main']),
            Group::make($side)
                ->extraAttributes(['class' => 'admin-form__side']),
        ])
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
}
