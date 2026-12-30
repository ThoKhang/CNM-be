<?php

namespace App\Services\Orders;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OrderQueries
{
    public function listing(?User $owner, array $filters): Builder
    {
        $payment = $this->paymentState();
        $orders = DonHang::query()->select('don_hang.*')->selectSub($payment, 'trang_thai_thanh_toan')
            ->when($owner, fn ($query) => $query->where('ma_nguoi_dung', $owner->getKey()))
            ->orderByDesc('ngay_dat')->orderByDesc('ma_don_hang');

        foreach (['ma_nguoi_dung', 'trang_thai_don_hang'] as $field) {
            if (isset($filters[$field])) {
                $orders->where($field, $filters[$field]);
            }
        }
        if (isset($filters['q'])) {
            $keyword = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $orders->whereRaw("ma_hien_thi_don_hang LIKE ? ESCAPE '!'", ['%'.$keyword.'%']);
        }
        if (isset($filters['tu_ngay'])) {
            $orders->where('ngay_dat', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['tu_ngay'], 'Asia/Ho_Chi_Minh')->utc());
        }
        if (isset($filters['den_ngay'])) {
            $orders->where('ngay_dat', '<', CarbonImmutable::createFromFormat('!Y-m-d', $filters['den_ngay'], 'Asia/Ho_Chi_Minh')->addDay()->utc());
        }
        if (isset($filters['trang_thai_thanh_toan'])) {
            $orders->whereRaw('COALESCE(('.$payment->toSql().'), ?) = ?', [
                ...$payment->getBindings(), ThanhToan::CHUA_THANH_TOAN, $filters['trang_thai_thanh_toan'],
            ]);
        }

        return $orders;
    }

    public function find(string $code, ?User $owner = null): DonHang
    {
        return DonHang::query()->where('ma_hien_thi_don_hang', $code)
            ->when($owner, fn ($query) => $query->where('ma_nguoi_dung', $owner->getKey()))
            ->first() ?? throw new OrderException('KHONG_TIM_THAY', 'Không tìm thấy đơn hàng.', 404);
    }

    public function byKey(User $owner, string $key): DonHang
    {
        return DonHang::query()->where('ma_nguoi_dung', $owner->getKey())
            ->where('khoa_yeu_cau_dat_hang', $key)->first()
            ?? throw new OrderException('KHONG_TIM_THAY', 'Không tìm thấy đơn hàng.', 404);
    }

    public function traDonCuaToi(User $owner, string $code): array
    {
        $order = $this->find($code, $owner);

        return ['ma_hien_thi_don_hang' => $order->ma_hien_thi_don_hang, 'trang_thai_don_hang' => $order->trang_thai_don_hang];
    }

    public function summary(DonHang $order, ?string $paymentStatus = null): array
    {
        return [
            'ma_don_hang' => (string) $order->getKey(),
            'ma_hien_thi_don_hang' => $order->ma_hien_thi_don_hang,
            'ma_nguoi_dung' => (string) $order->ma_nguoi_dung,
            'trang_thai_don_hang' => $order->trang_thai_don_hang,
            'trang_thai_thanh_toan' => $paymentStatus ?? $order->trang_thai_thanh_toan ?? ThanhToan::CHUA_THANH_TOAN,
            'tam_tinh' => $order->tam_tinh,
            'phi_van_chuyen' => $order->phi_van_chuyen,
            'tong_tien' => $order->tong_tien,
            'don_vi_tien_te' => $order->don_vi_tien_te,
            'ngay_dat' => $order->ngay_dat->toISOString(),
            'han_thanh_toan' => $order->han_thanh_toan->toISOString(),
        ];
    }

    public function detail(DonHang $order): array
    {
        $paymentStatus = $order->thanhToan()->reorder()
            ->orderByDesc('la_giao_dich_chot')->orderByDesc('ma_thanh_toan')->value('trang_thai_thanh_toan');
        $details = DB::table('chi_tiet_don_hang as ct')
            ->leftJoin('danh_gia as dg', 'dg.ma_chi_tiet_don_hang', '=', 'ct.ma_chi_tiet_don_hang')
            ->where('ct.ma_don_hang', $order->getKey())->orderBy('ct.ma_chi_tiet_don_hang')
            ->get(['ct.*', 'dg.ma_danh_gia']);
        $history = DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $order->getKey())
            ->orderBy('ngay_tao')->orderBy('ma_lich_su')->get(['trang_thai_cu', 'trang_thai_moi', 'ghi_chu', 'ngay_tao']);

        return $this->summary($order, $paymentStatus) + [
            'ten_nguoi_nhan' => $order->ten_nguoi_nhan,
            'so_dien_thoai_nhan' => $order->so_dien_thoai_nhan,
            'dia_chi_giao_hang' => $order->dia_chi_giao_hang,
            'ghi_chu' => $order->ghi_chu,
            'ly_do_huy' => $order->ly_do_huy,
            'ngay_xac_nhan' => $order->ngay_xac_nhan?->toISOString(),
            'ngay_giao_hang' => $order->ngay_giao_hang?->toISOString(),
            'ngay_huy' => $order->ngay_huy?->toISOString(),
            'dong' => $details->map(fn ($line) => [
                'ma_chi_tiet_don_hang' => (string) $line->ma_chi_tiet_don_hang,
                'ma_bien_the' => (string) $line->ma_bien_the,
                'ma_sku_luc_mua' => $line->ma_sku_luc_mua,
                'ten_san_pham_luc_mua' => $line->ten_san_pham_luc_mua,
                'thong_tin_bien_the_luc_mua' => $line->thong_tin_bien_the_luc_mua,
                'so_luong' => (int) $line->so_luong,
                'don_gia_luc_mua' => (int) $line->don_gia_luc_mua,
                'thanh_tien' => (int) $line->thanh_tien,
                'da_danh_gia' => $line->ma_danh_gia !== null,
            ]),
            'lich_su' => $history->map(fn ($entry) => [
                'trang_thai_cu' => $entry->trang_thai_cu,
                'trang_thai_moi' => $entry->trang_thai_moi,
                'ghi_chu' => $entry->ghi_chu,
                'ngay_tao' => CarbonImmutable::parse($entry->ngay_tao)->toISOString(),
            ]),
        ];
    }

    private function paymentState(): Builder
    {
        return ThanhToan::query()->select('trang_thai_thanh_toan')
            ->whereColumn('thanh_toan.ma_don_hang', 'don_hang.ma_don_hang')
            ->orderByDesc('la_giao_dich_chot')->orderByDesc('ma_thanh_toan')->limit(1);
    }
}
