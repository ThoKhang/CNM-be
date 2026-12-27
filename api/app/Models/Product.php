<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $fillable = [
        'ma_danh_muc', 'ma_thuong_hieu', 'ten_san_pham', 'duong_dan_tinh',
        'mo_ta_chi_tiet', 'thong_so_ky_thuat', 'gia_co_ban', 'trang_thai_ban', 'noi_bat',
    ];

    protected $table = 'san_pham';

    protected $primaryKey = 'ma_san_pham';

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'ma_danh_muc' => 'string', 'ma_thuong_hieu' => 'string',
            'gia_co_ban' => 'integer', 'thong_so_ky_thuat' => 'object',
            'noi_bat' => 'boolean', 'trang_thai_ban' => 'boolean',
        ];
    }

    public function originalIsEquivalent($key): bool
    {
        // So sánh JSON gốc vì Laravel coi {} và [] lồng nhau là cùng một mảng rỗng.
        if ($key === 'thong_so_ky_thuat') {
            return $this->getRawOriginal($key) === ($this->attributes[$key] ?? null);
        }

        return parent::originalIsEquivalent($key);
    }

    public function cover(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'ma_san_pham')->ofMany(
            ProductImage::COVER_ORDER,
            fn (Builder $query) => $query->whereNull('ma_bien_the'),
        );
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'ma_thuong_hieu');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'ma_danh_muc');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'ma_san_pham');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'ma_san_pham')->whereNull('ma_bien_the');
    }
}
