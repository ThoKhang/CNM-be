<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    protected function casts(): array
    {
        return ['ma_san_pham' => 'string', 'ma_bien_the' => 'string', 'la_anh_chinh' => 'boolean', 'thu_tu_hien_thi' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ma_san_pham');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'ma_bien_the');
    }
}
