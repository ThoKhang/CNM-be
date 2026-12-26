<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    protected $table = 'lich_su_ton_kho';

    protected $primaryKey = 'ma_lich_su_ton_kho';

    protected $keyType = 'string';

    protected $fillable = [
        'ma_bien_the', 'ma_don_hang', 'ma_nguoi_thuc_hien', 'loai_bien_dong',
        'so_luong_truoc', 'so_luong_thay_doi', 'so_luong_sau', 'ghi_chu',
    ];

    protected function casts(): array
    {
        return [
            'ma_bien_the' => 'string',
            'ma_don_hang' => 'string',
            'ma_nguoi_thuc_hien' => 'string',
            'so_luong_truoc' => 'integer',
            'so_luong_thay_doi' => 'integer',
            'so_luong_sau' => 'integer',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'ma_bien_the');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'ma_don_hang');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_thuc_hien');
    }
}
