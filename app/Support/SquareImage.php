<?php

namespace App\Support;

/**
 * Read-only compatibility shim for the retired square-image processor.
 *
 * Source images must never be modified. The legacy write entry points remain
 * as no-ops so existing callers cannot crop or overwrite files.
 */
final class SquareImage
{
    public const SIZE = 1080;

    /**
     * File name fragments for assets that are intentionally not content
     * images: logos, icons, social badges and payment marks.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_PATTERNS = [
        'logo',
        'facebook.',
        'twitter.',
        'youtube.',
        'linkedin.',
        'social.',
        'insta.',
        'instagram.',
        'amex.',
        'visa.',
        'mastercard.',
        'discover.',
        'paypal.',
        'check.jpg',
    ];

    public function isExcluded(string $path): bool
    {
        $basename = basename(strtolower($path));

        if (str_ends_with($basename, '.svg')) {
            return true;
        }

        foreach (self::EXCLUDED_PATTERNS as $pattern) {
            if (str_contains($basename, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public function isSquare(string $absolutePath): bool
    {
        $size = @getimagesize($absolutePath);

        return is_array($size) && $size[0] === self::SIZE && $size[1] === self::SIZE;
    }

    public function hasBackend(): bool
    {
        return false;
    }

    public function squarePublicPath(string $relativePath, bool $force = false): bool
    {
        return false;
    }

    public function square(string $absolutePath, bool $force = false): bool
    {
        return false;
    }
}
