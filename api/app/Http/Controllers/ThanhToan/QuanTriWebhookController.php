<?php

namespace App\Http\Controllers\ThanhToan;

use App\Http\Controllers\Controller;
use App\Models\SuKienWebhookStripe;
use App\Services\ThanhToan\XuLySuKienStripe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Lịch sử và xử lý lại webhook Stripe (A11-10, A11-11). */
class QuanTriWebhookController extends Controller
{
    /** GET /admin/webhooks · trang_thai_xu_ly, loai_su_kien, q (mã sự kiện hoặc mã đối tượng Stripe), ma_thanh_toan */
    public function index(Request $request): JsonResponse
    {
        $dl = $request->validate([
            'trang_thai_xu_ly' => ['nullable', Rule::in(['cho_xu_ly', 'da_xu_ly', 'that_bai'])],
            'loai_su_kien' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
            'ma_thanh_toan' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $truyVan = SuKienWebhookStripe::query();
        foreach (['trang_thai_xu_ly', 'loai_su_kien', 'ma_thanh_toan'] as $truong) {
            if (! empty($dl[$truong])) {
                $truyVan->where($truong, $dl[$truong]);
            }
        }
        if ($q = trim((string) ($dl['q'] ?? ''))) {
            $truyVan->where(fn ($w) => $w->where('ma_su_kien_stripe', $q)->orWhere('ma_doi_tuong_stripe', $q));
        }

        $trang = $truyVan->orderByDesc('ngay_nhan')->orderByDesc('ma_su_kien')
            ->paginate((int) ($dl['per_page'] ?? 12), ['*'], 'page', (int) ($dl['page'] ?? 1));

        return response()->json([
            'data' => collect($trang->items())->map(fn (SuKienWebhookStripe $s) => TrinhBay::suKien($s))->all(),
            'meta' => TrinhBay::meta($trang),
        ]);
    }

    /** GET /admin/webhooks/{id} · kèm tóm tắt đối tượng Stripe (không có thông tin cá nhân). */
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => TrinhBay::suKien(SuKienWebhookStripe::query()->findOrFail($id), true)]);
    }

    /** POST /admin/webhooks/{id}/retry · chỉ sự kiện đã xác minh chữ ký và chưa xử lý xong. */
    public function retry(Request $request, int $id, XuLySuKienStripe $xuLy): JsonResponse
    {
        $sk = SuKienWebhookStripe::query()->findOrFail($id);
        $ketQua = $xuLy->xuLyLai($sk, (int) $request->user()->getKey());
        $sk->refresh();

        return response()->json(['data' => TrinhBay::suKien($sk) + ['ket_qua_lan_nay' => $ketQua]],
            $sk->trang_thai_xu_ly === SuKienWebhookStripe::DA_XU_LY ? 200 : 422);
    }
}
