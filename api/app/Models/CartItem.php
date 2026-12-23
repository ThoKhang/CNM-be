<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    public const CREATED_AT = 'ngay_them';

    public const UPDATED_AT = null;

    protected $table = 'chi_tiet_gio_hang';

    protected $primaryKey = 'ma_chi_tiet_gio_hang';

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'so_luong' => 'integer',
            'da_chon' => 'boolean',
            'gia_luc_xac_nhan' => 'integer',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'ma_bien_the');
    }
}
