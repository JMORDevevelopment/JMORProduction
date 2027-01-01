<?php

namespace App\Models;

use App\Models\Concerns\HasSquareImage;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadioShow extends Model
{
    use HasSquareImage;
    use PublishesContent;

    protected $table = 'radio_show';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'link',
        'description',
        'show_date',
        'category_id',
        'image',
        'published',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryRadioShow::class, 'category_id', 'id');
    }
}
