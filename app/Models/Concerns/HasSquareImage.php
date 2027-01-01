<?php

namespace App\Models\Concerns;

trait HasSquareImage
{
    /**
     * The saved hook that used to center-crop and overwrite image files has
     * been removed. Content images are now shown in a square 1080x1080 box
     * with `object-fit: contain`, so the stored file must keep its original
     * shape and proportions.
     *
     * @return array<int, string>
     */
    public function squareImageAttributes(): array
    {
        return ['image'];
    }
}
