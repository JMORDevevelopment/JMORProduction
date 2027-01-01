<?php

namespace App\Models\Concerns;

/**
 * @deprecated Source images are never modified. This trait is intentionally a
 *             no-op to preserve model compatibility.
 */
trait HasSquareImage
{
    /**
     * @return array<int, string>
     */
    public function squareImageAttributes(): array
    {
        return ['image'];
    }
}
