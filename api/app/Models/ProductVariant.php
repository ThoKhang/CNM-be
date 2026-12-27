<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'bien_the_san_pham';

    protected $primaryKey = 'ma_bien_the';

    protected $keyType = 'string';

    protected $fillable = [
        'ma_sku', 'mau_sac', 'kich_thuoc_khung', 'kich_thuoc_banh', 'gia_ban', 'trang_thai_ban',
    ];

    protected function casts(): array
    {
        return ['ma_san_pham' => 'string',
            'gia_ban' => 'integer',
            'so_luong_ton' => 'integer',
            'trang_thai_ban' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ma_san_pham');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'ma_bien_the')->ofMany(ProductImage::COVER_ORDER);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'ma_bien_the');
    }
}
