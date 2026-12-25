<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationToken extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    protected $table = 'ma_xac_thuc';

    protected $primaryKey = 'ma_ban_ghi';

    protected $fillable = ['ma_token_bam', 'loai_xac_thuc', 'thoi_gian_het_han'];

    protected $hidden = ['ma_token_bam'];

    protected $casts = [
        'ma_nguoi_dung' => 'integer',
        'ngay_tao' => 'datetime',
        'thoi_gian_het_han' => 'datetime',
        'thoi_gian_su_dung' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
