<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CanhBaoDoiSoat extends Model
{
    public const CREATED_AT = 'ngay_tao';

    public const UPDATED_AT = null;

    protected $table = 'canh_bao_doi_soat';

    protected $primaryKey = 'ma_canh_bao';

    protected $guarded = ['ma_canh_bao'];

    protected function casts(): array
    {
        return [
            'du_lieu' => 'array',
            'da_xu_ly' => 'boolean',
            'ngay_tao' => 'datetime',
            'ngay_xu_ly' => 'datetime',
        ];
    }

    /**
     * Ghi một cảnh báo, bỏ qua nếu cùng khóa đã có. Khóa gồm loại và đối tượng nên
     * phát lại sự kiện không sinh cảnh báo trùng.
     */
    public static function ghi(string $loai, string $khoa, string $noiDung, array $thamChieu = [], array $duLieu = []): void
    {
        DB::table('canh_bao_doi_soat')->insertOrIgnore([
            'khoa_canh_bao' => $loai.':'.$khoa,
            'loai_canh_bao' => $loai,
            'ma_thanh_toan' => $thamChieu['ma_thanh_toan'] ?? null,
            'ma_don_hang' => $thamChieu['ma_don_hang'] ?? null,
            'ma_su_kien' => $thamChieu['ma_su_kien'] ?? null,
            'noi_dung' => mb_substr($noiDung, 0, 500),
            'du_lieu' => $duLieu === [] ? null : json_encode($duLieu, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
