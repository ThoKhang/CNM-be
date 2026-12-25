<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'san_pham';

    protected $primaryKey = 'ma_san_pham';

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['trang_thai_ban' => 'boolean'];
    }

    public function cover(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'ma_san_pham')->ofMany(
            ProductImage::COVER_ORDER,
            fn (Builder $query) => $query->whereNull('ma_bien_the'),
        );
    }
}
