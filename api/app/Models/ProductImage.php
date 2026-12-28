<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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

    // K06 và quản trị dùng cùng URL. Ảnh seed /images/ vẫn do frontend phục vụ.
    protected function duongDanAnh(): Attribute
    {
        return Attribute::get(function (?string $path) {
            if (str_starts_with($path ?? '', '/catalog/')) {
                return preg_match('~^/catalog/([a-z0-9-]+)/\1_img[1-9][0-9]*\.(jpg|png|webp|avif)$~D', $path)
                    ? url($path) : null;
            }

            if (! str_starts_with($path ?? '', '/storage/products/')) {
                return $path;
            }

            return url(Storage::disk('public')->url(substr($path, strlen('/storage/'))));
        });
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
