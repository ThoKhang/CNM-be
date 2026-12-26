<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ma_danh_muc_cha', 'ten_danh_muc', 'duong_dan_tinh', 'mo_ta', 'trang_thai_hien_thi'])]
class Category extends Model
{
    public $timestamps = false;

    protected $table = 'danh_muc';

    protected $primaryKey = 'ma_danh_muc';

    protected $keyType = 'string';

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'ma_danh_muc');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ma_danh_muc_cha');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'ma_danh_muc_cha');
    }

    public function scopeInVisibleTree(Builder $query): Builder
    {
        return $query->whereRaw('danh_muc.ma_danh_muc IN (
            WITH RECURSIVE visible_categories AS (
                SELECT ma_danh_muc FROM danh_muc
                WHERE ma_danh_muc_cha IS NULL AND trang_thai_hien_thi = 1
                UNION ALL
                SELECT c.ma_danh_muc FROM danh_muc c
                JOIN visible_categories p ON c.ma_danh_muc_cha = p.ma_danh_muc
                WHERE c.trang_thai_hien_thi = 1
            ) SELECT ma_danh_muc FROM visible_categories
        )');
    }

    protected function casts(): array
    {
        return [
            'ma_danh_muc_cha' => 'string',
            'trang_thai_hien_thi' => 'boolean',
        ];
    }
}
