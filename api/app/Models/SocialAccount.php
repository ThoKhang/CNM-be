<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAccount extends Model
{
    public const CREATED_AT = 'ngay_lien_ket';

    public const UPDATED_AT = null;

    protected $table = 'tai_khoan_mang_xa_hoi';

    protected $primaryKey = 'ma_tai_khoan_mxh';

    protected $fillable = ['nha_cung_cap', 'ma_nguoi_dung_nha_cung_cap'];

    protected $hidden = ['ma_nguoi_dung_nha_cung_cap'];

    protected $casts = [
        'ma_nguoi_dung' => 'integer',
        'ngay_lien_ket' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
