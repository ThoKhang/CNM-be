<?php

namespace App\Http\Controllers\ThanhToan;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Services\ThanhToan\PhienThanhToanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phía khách (K09): mở hoặc tái sử dụng phiên Checkout, xem các lần thử và tình trạng hoàn. */
class ThanhToanController extends Controller
{
    /** POST /orders/{ma}/checkout-session · body khoa_yeu_cau (hoặc header Idempotency-Key). */
    public function taoPhien(Request $request, string $ma, PhienThanhToanService $phien): JsonResponse
    {
        if (! $request->filled('khoa_yeu_cau') && $request->hasHeader('Idempotency-Key')) {
            $request->merge(['khoa_yeu_cau' => $request->header('Idempotency-Key')]);
        }
        $dl = $request->validate([
            'khoa_yeu_cau' => ['required', 'string', 'min:8', 'max:100', 'regex:/^[A-Za-z0-9._:\-]+$/'],
        ]);

        [$http, $tt] = $phien->taoHoacDungLai((int) $request->user()->getKey(), $ma, $dl['khoa_yeu_cau']);

        $body = TrinhBay::thanhToan($tt);
        if ($http === 202) {
            $body['trang_thai_phien'] = $tt->trang_thai_thanh_toan === ThanhToan::DANG_XU_LY ? 'dang_xu_ly' : 'dang_tao';
        }

        return response()->json(['data' => $body], $http);
    }

    /** GET /orders/{ma}/payments · chỉ chủ đơn; đơn của người khác trả 404. */
    public function danhSach(Request $request, string $ma): JsonResponse
    {
        $don = DonHang::query()
            ->where('ma_hien_thi_don_hang', $ma)
            ->where('ma_nguoi_dung', $request->user()->getKey())
            ->first();
        if (! $don) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng.', 'code' => 'KHONG_TIM_THAY'], 404);
        }

        $ds = ThanhToan::query()
            ->where('ma_don_hang', $don->ma_don_hang)
            ->with('yeuCauHoan')
            ->orderByDesc('ngay_tao')->orderByDesc('ma_thanh_toan')
            ->get();

        return response()->json([
            'data' => $ds->map(fn (ThanhToan $tt) => TrinhBay::thanhToan($tt))->all(),
            'don_hang' => [
                'ma_hien_thi_don_hang' => $don->ma_hien_thi_don_hang,
                'trang_thai_don_hang' => $don->trang_thai_don_hang,
                'han_thanh_toan' => $don->han_thanh_toan?->toIso8601String(),
            ],
        ]);
    }
}
