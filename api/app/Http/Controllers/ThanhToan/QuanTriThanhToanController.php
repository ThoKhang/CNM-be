<?php

namespace App\Http\Controllers\ThanhToan;

use App\Http\Controllers\Controller;
use App\Models\CanhBaoDoiSoat;
use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Services\ThanhToan\BaoCaoThanhToan;
use App\Services\ThanhToan\DoiSoatService;
use App\Services\ThanhToan\HoanTienService;
use App\Services\ThanhToan\LoiThanhToan;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Quản trị thanh toán (A11). */
class QuanTriThanhToanController extends Controller
{
    /** Ngày lọc và ngày báo cáo tính theo giờ Việt Nam, DB lưu UTC. */
    private const MUI_GIO = 'Asia/Ho_Chi_Minh';

    /** GET /admin/payments · q, trang_thai_thanh_toan, trang_thai_doi_soat, bat_thuong, tu_ngay, den_ngay, page, per_page */
    public function index(Request $request): JsonResponse
    {
        $dl = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'trang_thai_thanh_toan' => ['nullable', Rule::in(ThanhToan::TRANG_THAI)],
            'trang_thai_doi_soat' => ['nullable', Rule::in(ThanhToan::DOI_SOAT)],
            'bat_thuong' => ['nullable', 'boolean'],
            'tu_ngay' => ['nullable', 'date_format:Y-m-d'],
            'den_ngay' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tu_ngay') ? ['after_or_equal:tu_ngay'] : [])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $truyVan = ThanhToan::query()
            ->with('donHang:ma_don_hang,ma_hien_thi_don_hang,trang_thai_don_hang')
            ->withCount(['canhBao as so_canh_bao_mo' => fn (Builder $q) => $q->where('da_xu_ly', false)]);

        if ($q = trim((string) ($dl['q'] ?? ''))) {
            // A11-04: tìm theo mã Stripe (phiên, payment intent, charge) hoặc mã đơn hiển thị.
            $truyVan->where(fn (Builder $w) => $w
                ->where('ma_phien_stripe', $q)
                ->orWhere('ma_payment_intent_stripe', $q)
                ->orWhere('ma_charge_stripe', $q)
                ->orWhereIn('ma_thanh_toan', fn ($s) => $s->select('ma_thanh_toan')->from('yeu_cau_hoan_tien')->where('ma_hoan_stripe', $q))
                ->orWhereHas('donHang', fn (Builder $d) => $d->where('ma_hien_thi_don_hang', $q)));
        }
        if (! empty($dl['trang_thai_thanh_toan'])) {
            $truyVan->where('trang_thai_thanh_toan', $dl['trang_thai_thanh_toan']);
        }
        if (! empty($dl['trang_thai_doi_soat'])) {
            $truyVan->where('trang_thai_doi_soat', $dl['trang_thai_doi_soat']);
        }
        if ($request->boolean('bat_thuong')) {
            // A11-09: có cảnh báo chưa xử lý, lệch hoặc chưa rõ kết quả.
            $truyVan->where(fn (Builder $w) => $w
                ->whereIn('trang_thai_doi_soat', ['lech', 'chua_ro'])
                ->orWhereHas('canhBao', fn (Builder $c) => $c->where('da_xu_ly', false)));
        }
        // Ngày lọc là ngày Việt Nam, ngay_tao lưu UTC.
        if (! empty($dl['tu_ngay'])) {
            $truyVan->where('ngay_tao', '>=', Carbon::parse($dl['tu_ngay'], self::MUI_GIO)->utc());
        }
        if (! empty($dl['den_ngay'])) {
            $truyVan->where('ngay_tao', '<', Carbon::parse($dl['den_ngay'], self::MUI_GIO)->addDay()->utc());
        }

        $trang = $truyVan->orderByDesc('ngay_tao')->orderByDesc('ma_thanh_toan')
            ->paginate((int) ($dl['per_page'] ?? 12), ['*'], 'page', (int) ($dl['page'] ?? 1));

        return response()->json([
            'data' => collect($trang->items())->map(fn (ThanhToan $tt) => TrinhBay::thanhToan($tt, true))->all(),
            'meta' => TrinhBay::meta($trang),
        ]);
    }

    /** GET /admin/payments/{id} · kèm hoàn, sự kiện, cảnh báo và các lần thử khác của cùng đơn (A11-03). */
    public function show(int $id): JsonResponse
    {
        $tt = ThanhToan::query()->with(['donHang', 'yeuCauHoan', 'suKien', 'canhBao'])->findOrFail($id);
        $cacLanThu = ThanhToan::query()->where('ma_don_hang', $tt->ma_don_hang)->orderBy('ma_thanh_toan')->get();

        return response()->json(['data' => TrinhBay::thanhToan($tt, true) + [
            'su_kien' => $tt->suKien->map(fn (SuKienWebhookStripe $s) => TrinhBay::suKien($s))->all(),
            'canh_bao' => $tt->canhBao->map(fn (CanhBaoDoiSoat $c) => TrinhBay::canhBao($c))->all(),
            'cac_lan_thu_cua_don' => $cacLanThu->map(fn (ThanhToan $t) => [
                'ma_thanh_toan' => (string) $t->ma_thanh_toan,
                'trang_thai_thanh_toan' => $t->trang_thai_thanh_toan,
                'la_giao_dich_chot' => (bool) $t->la_giao_dich_chot,
                'so_tien' => (int) $t->so_tien,
                'ngay_tao' => $t->ngay_tao?->toIso8601String(),
            ])->all(),
        ]]);
    }

    /** POST /admin/payments/{id}/reconcile · đối chiếu với Stripe theo mã thật (A11-06). */
    public function reconcile(int $id, DoiSoatService $doiSoat): JsonResponse
    {
        $tt = ThanhToan::query()->findOrFail($id);
        try {
            $kq = $doiSoat->doiSoat($tt);
        } catch (LoiYeuCauStripe) {
            throw new LoiThanhToan(502, 'STRIPE_TU_CHOI', 'Stripe từ chối tra cứu giao dịch này. Kiểm tra khóa Stripe và mã phiên.');
        }

        return response()->json(['data' => $kq]);
    }

    /** POST /admin/payments/{id}/refund · body khoa_yeu_cau, ly_do. Hoàn toàn phần một lần (A11-07). */
    public function refund(Request $request, int $id, HoanTienService $hoanTien): JsonResponse
    {
        if (! $request->filled('khoa_yeu_cau') && $request->hasHeader('Idempotency-Key')) {
            $request->merge(['khoa_yeu_cau' => $request->header('Idempotency-Key')]);
        }
        $dl = $request->validate([
            'khoa_yeu_cau' => ['required', 'string', 'min:8', 'max:100', 'regex:/^[A-Za-z0-9._:\-]+$/'],
            'ly_do' => ['required', 'string', 'max:255'],
        ]);

        ThanhToan::query()->findOrFail($id);
        [$http, $yc] = $hoanTien->deNghiHoan($id, $dl['khoa_yeu_cau'], $dl['ly_do'], 'quan_tri', (int) $request->user()->getKey());

        // 202 khi Stripe chưa báo kết quả cuối: FE theo dõi qua GET /admin/payments/{id}.
        $cuoi = in_array($yc->trang_thai_hoan, ['thanh_cong', 'that_bai'], true);

        return response()->json(['data' => TrinhBay::yeuCauHoan($yc, true)], $cuoi ? $http : 202);
    }

    /** GET /admin/payments/summary?tu_ngay=&den_ngay= · thu trừ hoàn theo kỳ, ngày Việt Nam như dashboard. */
    public function summary(Request $request, BaoCaoThanhToan $baoCao): JsonResponse
    {
        $dl = $request->validate([
            'tu_ngay' => ['required', 'date_format:Y-m-d'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
        ]);
        $tu = Carbon::parse($dl['tu_ngay'], self::MUI_GIO);
        $den = Carbon::parse($dl['den_ngay'], self::MUI_GIO);
        if ($tu->diffInDays($den) > 366) {
            return response()->json(['message' => 'Kỳ tối đa 366 ngày.', 'code' => 'KY_QUA_DAI'], 422);
        }

        return response()->json(['data' => ['mui_gio' => self::MUI_GIO, ...$baoCao->theoKy($tu, $den, gioVietNam: true)]]);
    }
}
