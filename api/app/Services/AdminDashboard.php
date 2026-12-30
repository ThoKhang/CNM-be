<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Services\ThanhToan\BaoCaoThanhToan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboard
{
    public const TIME_ZONE = 'Asia/Ho_Chi_Minh';

    public function __construct(private readonly BaoCaoThanhToan $payments) {}

    public function summarize(Carbon $start, Carbon $end): array
    {
        $from = $start->copy()->utc();
        $until = $end->copy()->addDay()->utc();

        return DB::transaction(function () use ($start, $end, $from, $until): array {
            $revenue = $this->payments->theoKy($start, $end, gioVietNam: true);
            $orders = DonHang::query()->where('ngay_dat', '>=', $from)->where('ngay_dat', '<', $until);
            $counts = (clone $orders)->selectRaw('trang_thai_don_hang, COUNT(*) AS so_don')
                ->groupBy('trang_thai_don_hang')->pluck('so_don', 'trang_thai_don_hang');
            $statuses = array_fill_keys(DonHang::TRANG_THAI, 0);
            foreach ($counts as $status => $count) {
                $statuses[$status] = (int) $count;
            }
            $pending = (clone $orders)
                ->whereIn('trang_thai_don_hang', [DonHang::CHO_XAC_NHAN, DonHang::DA_XAC_NHAN])
                ->whereHas('thanhToan', fn ($query) => $query->where('la_giao_dich_chot', true)
                    ->where('trang_thai_thanh_toan', ThanhToan::DA_THANH_TOAN));

            // ngay_giao_hang is set at dispatch. The status log records actual delivery.
            $delivered = DB::table('lich_su_trang_thai_don_hang')
                ->selectRaw('ma_don_hang, MIN(ngay_tao) AS da_giao_luc')
                ->where('trang_thai_moi', DonHang::DA_GIAO)->groupBy('ma_don_hang');
            $sold = DB::table('chi_tiet_don_hang as ct')
                ->joinSub($delivered, 'giao', 'giao.ma_don_hang', '=', 'ct.ma_don_hang')
                ->join('bien_the_san_pham as bt', 'bt.ma_bien_the', '=', 'ct.ma_bien_the')
                ->where('giao.da_giao_luc', '>=', $from)->where('giao.da_giao_luc', '<', $until);
            $stock = DB::table('bien_the_san_pham as bt')
                ->join('san_pham as sp', 'sp.ma_san_pham', '=', 'bt.ma_san_pham')
                ->where('bt.trang_thai_ban', true)->where('sp.trang_thai_ban', true)
                ->where('bt.so_luong_ton', '<=', config('inventory.low_stock_threshold'));
            $stockCounts = (clone $stock)->selectRaw(
                'COUNT(CASE WHEN bt.so_luong_ton = 0 THEN 1 END) AS het_hang, COUNT(CASE WHEN bt.so_luong_ton > 0 THEN 1 END) AS sap_het'
            )->first();

            return [
                'tu_ngay' => $revenue['tu_ngay'],
                'den_ngay' => $revenue['den_ngay'],
                'mui_gio' => self::TIME_ZONE,
                'tong' => [
                    'tong_thu' => $revenue['tong']['tong_thu'],
                    'tong_hoan' => $revenue['tong']['tong_hoan'],
                    'thuc_thu' => $revenue['tong']['thuc_thu'],
                    'don_hang' => array_sum($statuses),
                    'don_can_xu_ly' => (clone $pending)->count(),
                    'khach_hang' => DB::table('nguoi_dung')->where('vai_tro', 'user')->count(),
                    'san_pham' => DB::table('san_pham')->count(),
                    'da_ban' => (int) (clone $sold)->sum('ct.so_luong'),
                    'sap_het' => (int) $stockCounts->sap_het,
                    'het_hang' => (int) $stockCounts->het_hang,
                ],
                'doanh_thu_theo_ngay' => $revenue['theo_ngay'],
                'don_theo_trang_thai' => $statuses,
                'ban_chay' => $sold->join('san_pham as sp', 'sp.ma_san_pham', '=', 'bt.ma_san_pham')
                    ->selectRaw('sp.ma_san_pham, sp.ten_san_pham, SUM(ct.so_luong) AS so_luong')
                    ->groupBy('sp.ma_san_pham', 'sp.ten_san_pham')
                    ->orderByDesc('so_luong')->orderBy('sp.ma_san_pham')->limit(8)->get()
                    ->map(fn (object $row): array => [
                        'ma_san_pham' => (string) $row->ma_san_pham,
                        'ten_san_pham' => $row->ten_san_pham,
                        'so_luong' => (int) $row->so_luong,
                    ]),
                'canh_bao_ton' => $stock->orderBy('bt.so_luong_ton')->orderBy('bt.ma_bien_the')->limit(8)
                    ->get(['bt.ma_sku', 'sp.ten_san_pham', 'bt.so_luong_ton']),
                'don_can_xu_ly' => $pending->orderBy('ngay_dat')->orderBy('ma_don_hang')->limit(8)->get()
                    ->map(fn (DonHang $order): array => [
                        'ma_don_hang' => (string) $order->getKey(),
                        'ma_hien_thi_don_hang' => $order->ma_hien_thi_don_hang,
                        'ten_nguoi_nhan' => $order->ten_nguoi_nhan,
                        'ngay_dat' => $order->ngay_dat->toISOString(),
                        'tong_tien' => $order->tong_tien,
                        'trang_thai_don_hang' => $order->trang_thai_don_hang,
                    ]),
            ];
        });
    }
}
