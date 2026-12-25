<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    public const COVER_ORDER = [
        'la_anh_chinh' => 'max',
        'thu_tu_hien_thi' => 'min',
        'ma_hinh_anh' => 'min',
    ];

    public $timestamps = false;

    protected $table = 'hinh_anh_san_pham';

    protected $primaryKey = 'ma_hinh_anh';

    protected $keyType = 'string';
}
