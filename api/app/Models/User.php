<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = 'ngay_cap_nhat';

    protected $table = 'nguoi_dung';

    protected $primaryKey = 'ma_nguoi_dung';

    protected $fillable = ['ho_ten', 'ten_dang_nhap', 'email', 'mat_khau', 'so_dien_thoai', 'anh_dai_dien'];

    protected $hidden = ['mat_khau'];

    protected $casts = [
        'mat_khau' => 'hashed',
        'trang_thai_hoat_dong' => 'boolean',
        'thoi_gian_xac_thuc_email' => 'datetime',
        'ngay_tao' => 'datetime',
        'ngay_cap_nhat' => 'datetime',
    ];

    protected $authPasswordName = 'mat_khau';

    protected $rememberTokenName = null;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->ten_dang_nhap === null) {
                $user->ten_dang_nhap = 'user_'.Str::lower(Str::random(12));
            }
        });
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function verificationTokens(): HasMany
    {
        return $this->hasMany(VerificationToken::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class, 'ma_nguoi_dung');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(DonHang::class, 'ma_nguoi_dung');
    }

    /**
     * @return HasMany<DiaChiNguoiDung, $this>
     */
    public function diaChis(): HasMany
    {
        return $this->hasMany(DiaChiNguoiDung::class, 'ma_nguoi_dung', 'ma_nguoi_dung');
    }
}
