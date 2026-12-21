<?php

namespace App\Models;

use App\Models\Concerns\HasSquareImage;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasSquareImage;

    protected $table = 'pages';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'link',
        'description',
        'image',
        'priority',
        'slider_status',
        'menu_location',
        'form_id',
        'meta_title',
        'meta_keywords',
        'meta_description',
        'menu_status',
    ];
}
