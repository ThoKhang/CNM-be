<?php

namespace App\Services\ThanhToan;

use App\Models\ThanhToan;
use App\Models\YeuCauHoanTien;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Thu trừ hoàn theo kỳ. DB lưu UTC, kỳ và từng ngày tính theo giờ Việt Nam cho cả payments/summary và Dashboard A02.
 * - Thu: lần thu đã chốt (la_giao_dich_chot = 1), tính theo thoi_gian_thanh_toan.
 *   Khoản thu muộn hoặc trùng (không chốt) đếm riêng để không lẫn vào doanh thu.
 * - Hoàn: yêu cầu thành công, tính theo ngay_hoan_tat, kể cả hoàn cho khoản không chốt.
 * Mỗi lần thu chỉ có một dòng thanh_toan nên nối không đếm lặp.
 */
class BaoCaoThanhToan
{
    public const MUI_GIO = 'Asia/Ho_Chi_Minh';

    /** Chỉ lấy ngày lịch của hai tham số, không phụ thuộc múi giờ người gọi gắn vào. */
    public function theoKy(Carbon $tuNgay, Carbon $denNgay): array
    {
        $tu = Carbon::parse($tuNgay->toDateString(), self::MUI_GIO);
        $den = Carbon::parse($denNgay->toDateString(), self::MUI_GIO);
        $tuUtc = $tu->copy()->utc();
        $denUtc = $den->copy()->addDay()->utc();
        $ngayThu = 'DATE(DATE_ADD(thoi_gian_thanh_toan, INTERVAL 7 HOUR))';
        $ngayHoan = 'DATE(DATE_ADD(ngay_hoan_tat, INTERVAL 7 HOUR))';

        $thu = DB::table('thanh_toan')
            ->selectRaw("$ngayThu AS ngay, SUM(CASE WHEN la_giao_dich_chot = 1 THEN so_tien ELSE 0 END) AS tong_thu")
            ->selectRaw('SUM(CASE WHEN la_giao_dich_chot = 0 THEN so_tien ELSE 0 END) AS thu_chua_chot')
            ->selectRaw('SUM(la_giao_dich_chot = 1) AS so_lan_thu')
            ->whereIn('trang_thai_thanh_toan', [ThanhToan::DA_THANH_TOAN, ThanhToan::HOAN_TIEN])
            ->where('thoi_gian_thanh_toan', '>=', $tuUtc)->where('thoi_gian_thanh_toan', '<', $denUtc)
            ->groupByRaw($ngayThu)
            ->get()->keyBy('ngay');

        $hoan = DB::table('yeu_cau_hoan_tien')
            ->selectRaw("$ngayHoan AS ngay, SUM(so_tien) AS tong_hoan, COUNT(*) AS so_lan_hoan")
            ->where('trang_thai_hoan', YeuCauHoanTien::THANH_CONG)
            ->where('ngay_hoan_tat', '>=', $tuUtc)->where('ngay_hoan_tat', '<', $denUtc)
            ->groupByRaw($ngayHoan)
            ->get()->keyBy('ngay');

        $chuoi = [];
        $tong = ['tong_thu' => 0, 'tong_hoan' => 0, 'thuc_thu' => 0, 'thu_chua_chot' => 0, 'so_lan_thu' => 0, 'so_lan_hoan' => 0];
        for ($ngay = $tu->copy(); $ngay->lte($den); $ngay->addDay()) {
            $k = $ngay->toDateString();
            $t = $thu[$k] ?? null;
            $h = $hoan[$k] ?? null;
            $dong = [
                'ngay' => $k,
                'tong_thu' => (int) ($t->tong_thu ?? 0),
                'tong_hoan' => (int) ($h->tong_hoan ?? 0),
                'thu_chua_chot' => (int) ($t->thu_chua_chot ?? 0),
                'so_lan_thu' => (int) ($t->so_lan_thu ?? 0),
                'so_lan_hoan' => (int) ($h->so_lan_hoan ?? 0),
            ];
            $dong['thuc_thu'] = $dong['tong_thu'] - $dong['tong_hoan'];
            foreach ($tong as $truong => $_) {
                $tong[$truong] += $dong[$truong];
            }
            $chuoi[] = $dong;
        }

        return ['tu_ngay' => $tu->toDateString(), 'den_ngay' => $den->toDateString(), 'mui_gio' => self::MUI_GIO, 'don_vi_tien_te' => 'VND', 'tong' => $tong, 'theo_ngay' => $chuoi];
    }
}
