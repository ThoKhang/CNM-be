<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['ho_ten', 'email', 'mat_khau', 'so_dien_thoai', 'anh_dai_dien'])]
#[Hidden(['mat_khau'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'nguoi_dung';

    protected $primaryKey = 'ma_nguoi_dung';

    protected $authPasswordName = 'mat_khau';

    protected $rememberTokenName = null;

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class, 'ma_nguoi_dung');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thoi_gian_xac_thuc_email' => 'datetime',
            'trang_thai_hoat_dong' => 'boolean',
            'mat_khau' => 'hashed',
        ];
    }

    /**
     * @return HasMany<DiaChiNguoiDung, $this>
     */
    public function diaChis(): HasMany
    {
        return $this->hasMany(DiaChiNguoiDung::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
