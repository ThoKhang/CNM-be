<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'gio_hang';

    protected $primaryKey = 'ma_gio_hang';

    protected $keyType = 'string';

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'ma_gio_hang')->orderBy('ma_chi_tiet_gio_hang');
    }
}
