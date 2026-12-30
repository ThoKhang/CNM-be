<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhienChat extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'phien_chat';

    protected $primaryKey = 'ma_phien_chat';

    protected $keyType = 'string';

    protected $fillable = ['tieu_de_phien', 'ma_nguoi_dung', 'ma_khach_vang_lai'];

    protected $hidden = ['ma_khach_vang_lai', 'ma_nguoi_dung', 'ma_admin_phu_trach'];

    protected $casts = [
        'het_han' => 'datetime',
        'bo_loc' => 'array',
        'ngu_canh' => 'array',
        'phien_ban_ngu_canh' => 'integer',
        'ngu_canh_het_han' => 'datetime',
        'phien_ban_bo_loc' => 'integer',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(TinNhanChat::class, 'ma_phien_chat');
    }

    public function readOnly(): bool
    {
        return $this->che_do === 'da_dong' || ($this->het_han !== null && ! $this->het_han->isFuture());
    }
}
