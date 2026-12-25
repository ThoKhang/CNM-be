<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ma_danh_muc_cha', 'ten_danh_muc', 'duong_dan_tinh', 'mo_ta', 'trang_thai_hien_thi'])]
class Category extends Model
{
    public $timestamps = false;

    protected $table = 'danh_muc';

    protected $primaryKey = 'ma_danh_muc';

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ma_danh_muc_cha');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'ma_danh_muc_cha');
    }

    protected function casts(): array
    {
        return [
            'trang_thai_hien_thi' => 'boolean',
        ];
    }
}
