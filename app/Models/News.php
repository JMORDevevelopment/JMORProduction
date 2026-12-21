<?php

namespace App\Models;

use App\Models\Concerns\HasSquareImage;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    use HasSquareImage;

    protected $table = 'news';

    protected $primaryKey = 'news_id';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'priority',
        'type',
        'description',
        'link',
        'image',
        'published',
    ];
}
