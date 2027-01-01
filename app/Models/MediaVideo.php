<?php

namespace App\Models;

use App\Models\Concerns\PublishesContent;
use Illuminate\Database\Eloquent\Model;

class MediaVideo extends Model
{
    use PublishesContent;

    protected $table = 'media_video';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'link',
        'description',
        'video_link',
        'published',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];
}
