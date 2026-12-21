<?php

namespace App\Models\Concerns;

use App\Support\SquareImage;

trait HasSquareImage
{
    public static function bootHasSquareImage(): void
    {
        static::saved(function (self $model): void {
            $squareImage = app(SquareImage::class);

            foreach ($model->squareImageAttributes() as $attribute) {
                $path = $model->getAttribute($attribute);

                if (is_string($path) && trim($path) !== '') {
                    $squareImage->squarePublicPath($path);
                }
            }
        });
    }

    /**
     * @return array<int, string>
     */
    public function squareImageAttributes(): array
    {
        return ['image'];
    }
}
