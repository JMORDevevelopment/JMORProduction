<?php

namespace App\Filament\Admin\Forms;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Component;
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
 *
 * The shell spans every column of the page form schema. Filament's
 * `CreateRecord::defaultForm()` puts that schema in a two column grid
 * unless a resource overrides the column count, so a shell that did not
 * span both columns would only get half of the content width.
 */
final class AdminFormLayout
{
    /**
     * @param  array<int, Component>  $main  cards stacked in the two-of-three column
     * @param  array<int, Component>  $side  static cards in the one-of-three column
     */
    public static function make(array $main, array $side = []): Group
    {
        $mainColumn = Group::make($main)
            ->extraAttributes(['class' => 'admin-form__main']);

        // With no side column the main group has to cover the whole row,
        // otherwise the third grid column would stay empty.
        $mainColumn->columnSpan($side === [] ? ['default' => 'full'] : ['default' => 1, 'lg' => 2]);

        $columns = [$mainColumn];

        if ($side !== []) {
            $columns[] = Group::make($side)
                ->columnSpan(['default' => 1, 'lg' => 1])
                ->extraAttributes(['class' => 'admin-form__side']);
        }

        return Group::make($columns)
            ->columnSpanFull()
            ->columns(['default' => 1, 'lg' => 3])
            ->extraAttributes(['class' => 'admin-form']);
    }

    /**
     * Wrap a flat field list in the shared shell.
     *
     * Uploads, date pickers and status/priority style flags move to the
     * narrow side column; every other field (including nested sections,
     * repeaters and tabs, which are not fields) stays in the main card.
     * Resources that need a hand-authored split use `make()` directly.
     *
     * @param  array<int, Component>  $components
     */
    public static function auto(array $components): Group
    {
        $main = [];
        $uploads = [];
        $schedule = [];
        $settings = [];

        foreach ($components as $component) {
            if ($component instanceof FileUpload) {
                $uploads[] = $component;
            } elseif ($component instanceof DateTimePicker || $component instanceof DatePicker || $component instanceof TimePicker) {
                $schedule[] = $component;
            } elseif (self::isSetting($component)) {
                $settings[] = $component;
            } else {
                $main[] = $component;
            }
        }

        $side = array_values(array_filter([
            $uploads === [] ? null : self::card('Media', $uploads),
            $schedule === [] ? null : self::card('Schedule', $schedule),
            $settings === [] ? null : self::card('Settings', $settings),
        ]));

        if ($main === []) {
            return self::make($side);
        }

        // A form authored entirely from sections keeps them as its cards
        // instead of burying them inside another card.
        $sections = array_values(array_filter($main, fn (Component $component): bool => $component instanceof Section));

        if (count($sections) === count($main)) {
            return self::make($sections, $side);
        }

        return self::make([self::card('Details', $main)], $side);
    }

    /**
     * Flags that behave like publish settings rather than content.
     */
    private static function isSetting(Component $component): bool
    {
        if (! $component instanceof Field) {
            return false;
        }

        return (bool) preg_match(
            '/^(status|priority|is_active|active|featured|visible|enabled|sort|sort_order|position)$/',
            $component->getName(),
        );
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
     *
     * It does not: the bar is a normal row at the end of the form, so it
     * can never cover a field.
     */
    public static function formActionsAreSticky(): bool
    {
        return false;
    }
}
