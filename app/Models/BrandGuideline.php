<?php

namespace App\Models;

use App\Models\Concerns\HasSquareImage;
use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;

class BrandGuideline extends Model
{
    use HasSquareImage;
    use PublishesContent;

    protected $table = 'brand_guidelines';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'link',
        'description',
        'image',
        'published',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];
}
