<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Shared publish-date behaviour for public content models.
 *
 * The scope is local, not global: public queries call `->published()`
 * explicitly, while every admin query still sees all rows.
 */
trait PublishesContent
{
    public static function bootPublishesContent(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->published)) {
                $model->published = now();
            }
        });
    }

    /**
     * Only rows whose publish date has passed.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('published'), '<=', now());
    }
}
