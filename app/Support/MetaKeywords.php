<?php

namespace App\Support;

use Filament\Forms\Components\TagsInput;

class MetaKeywords
{
    /**
     * Split a stored or submitted meta keywords value into individual
     * keywords, treating every comma as a separator and dropping blanks.
     *
     * @return list<string>
     */
    public static function split(mixed $state): array
    {
        $keywords = is_array($state) ? $state : explode(',', (string) ($state ?? ''));

        return array_values(array_filter(
            array_map('trim', $keywords),
            static fn (string $keyword): bool => $keyword !== '',
        ));
    }

    /**
     * Canonical storage format: individual keywords joined with ", ".
     */
    public static function join(mixed $state): string
    {
        return implode(', ', self::split($state));
    }

    /**
     * The shared meta keywords field: one badge per keyword, stored in the
     * same comma-separated format every resource already uses.
     *
     * The combined length of the keywords (joined with ", ") is limited to
     * $maxLength. The server rule stays as the guard; the Alpine component in
     * admin-tags-limit.js stops typing and pasting past the limit and shows a
     * live character counter.
     */
    public static function field(string $name = 'meta_keywords', int $maxLength = 255): TagsInput
    {
        return TagsInput::make($name)
            ->afterStateHydrated(function (TagsInput $component): void {
                $component->hydrateTags();

                $component->state(self::split($component->getState()));
            })
            ->dehydrateStateUsing(fn ($state): string => self::join($state))
            ->mutateStateForValidationUsing(fn ($state): string => self::join($state))
            ->separator(',')
            ->splitKeys([','])
            ->rule('max:'.$maxLength)
            ->extraAlpineAttributes([
                'x-init' => 'window.jmorTagsLimit && window.jmorTagsLimit($el, this, '.$maxLength.')',
            ]);
    }
}
