<?php

namespace App\Models;

use App\Models\Concerns\HasSquareImage;
use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    use HasSquareImage;

    protected $table = 'slider';

    protected $primaryKey = 'slider_id';

    public $timestamps = false;

    protected $fillable = [
        'slider_name',
        'slider_desc',
        'slider_image',
        'slider_link',
        'priority',
    ];

    /**
     * @return array<int, string>
     */
    public function squareImageAttributes(): array
    {
        return ['slider_image'];
    }
}
