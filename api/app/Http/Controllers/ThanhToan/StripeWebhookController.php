<?php

namespace App\Http\Controllers\ThanhToan;

use App\Http\Controllers\Controller;
use App\Models\SuKienWebhookStripe;
use App\Services\ThanhToan\ChuKyKhongHopLe;
use App\Services\ThanhToan\XuLySuKienStripe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use function Illuminate\Support\defer;

/**
 * POST /api/v1/stripe/webhook (H02-02, H02-03).
 * Không dùng cookie hay CSRF: yêu cầu từ Stripe không mang Origin của FE nên Sanctum không coi là stateful.
 * Trả 2xx chỉ sau khi đã lưu sự kiện; lỗi lưu trả 5xx để Stripe gửi lại.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, XuLySuKienStripe $suKien): JsonResponse
    {
        try {
            [$dong] = $suKien->tiepNhan($request->getContent(), $request->header('Stripe-Signature'));
        } catch (ChuKyKhongHopLe) {
            return response()->json(['message' => 'Chữ ký webhook không hợp lệ.', 'code' => 'CHU_KY_KHONG_HOP_LE'], 400);
        }

        if ($dong->trang_thai_xu_ly !== SuKienWebhookStripe::DA_XU_LY) {
            $ma = (int) $dong->ma_su_kien;
            // Chạy sau khi đã trả phản hồi cho Stripe. Nếu tiến trình chết giữa chừng, lệnh thanh-toan:quet xử lý lại.
            defer(fn () => app(XuLySuKienStripe::class)->xuLy($ma));
        }

        return response()->json(['received' => true]);
    }
}
