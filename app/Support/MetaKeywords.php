<?php

namespace App\Support;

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
}
