<?php

namespace App\Services\ThanhToan;

use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Services\ThanhToan\Stripe\CongStripe;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

/**
 * Tách tiếp nhận sự kiện khỏi thay đổi nghiệp vụ (BE-DQ-2, BE-DQ-6).
 *
 * - tiepNhan(): xác minh chữ ký trên raw body, lưu bền vững theo ID sự kiện (UNIQUE), rồi mới trả 2xx.
 * - xuLy(): khóa dòng sự kiện, bỏ qua nếu đã xử lý (khóa sự kiện), rồi áp nghiệp vụ với điều kiện
 *   riêng (thứ bậc trạng thái, chốt duy nhất, outbox duy nhất). Lỗi ghi that_bai để quét hoặc xử lý lại.
 */
class XuLySuKienStripe
{
    /** Loại sự kiện có nghiệp vụ. Loại khác vẫn được lưu và đánh dấu bỏ qua. */
    public const LOAI_XU_LY = [
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
        'checkout.session.async_payment_failed',
        'checkout.session.expired',
        'refund.created',
        'refund.updated',
        'refund.failed',
        'charge.refunded',
    ];

    public function __construct(
        private readonly XuLyKetQuaThanhToan $ketQua,
        private readonly HoanTienService $hoanTien,
        private readonly CongStripe $stripe,
    ) {}

    /**
     * @return array{0: SuKienWebhookStripe, 1: bool} sự kiện và cờ lần đầu nhận
     *
     * @throws ChuKyKhongHopLe
     */
    public function tiepNhan(string $noiDungGoc, ?string $chuKy): array
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '' || $chuKy === null || $chuKy === '') {
            throw new ChuKyKhongHopLe;
        }

        try {
            $suKien = Webhook::constructEvent($noiDungGoc, $chuKy, $secret, config('services.stripe.webhook_tolerance'));
        } catch (SignatureVerificationException|UnexpectedValueException) {
            throw new ChuKyKhongHopLe;
        }

        $duLieu = json_decode($noiDungGoc, true, 512, JSON_THROW_ON_ERROR);
        $doiTuong = $duLieu['data']['object'] ?? [];

        DB::table('su_kien_webhook_stripe')->insertOrIgnore([
            'ma_su_kien_stripe' => $suKien->id,
            'loai_su_kien' => mb_substr((string) $suKien->type, 0, 100),
            'ma_doi_tuong_stripe' => is_string($doiTuong['id'] ?? null) ? $doiTuong['id'] : null,
            'thoi_gian_tao_stripe' => is_int($duLieu['created'] ?? null) ? Carbon::createFromTimestamp($duLieu['created']) : null,
            'du_lieu_su_kien' => $noiDungGoc,
            'trang_thai_xu_ly' => SuKienWebhookStripe::CHO_XU_LY,
        ]);

        $dong = SuKienWebhookStripe::query()->where('ma_su_kien_stripe', $suKien->id)->firstOrFail();

        return [$dong, $dong->trang_thai_xu_ly === SuKienWebhookStripe::CHO_XU_LY && $dong->so_lan_xu_ly === 0];
    }

    /** @return string ket_qua_xu_ly */
    public function xuLy(int $maSuKien): string
    {
        // Gọi Stripe (nếu cần) trước khi mở transaction để không giữ khóa trong lúc chờ mạng.
        $loai = SuKienWebhookStripe::query()->whereKey($maSuKien)->value('loai_su_kien');
        $dsHoan = null;
        try {
            if ($loai === 'charge.refunded') {
                $dsHoan = $this->layDsHoanChoCharge($maSuKien);
            }

            return DB::transaction(function () use ($maSuKien, $dsHoan) {
                $sk = SuKienWebhookStripe::query()->whereKey($maSuKien)->lockForUpdate()->firstOrFail();
                if ($sk->trang_thai_xu_ly === SuKienWebhookStripe::DA_XU_LY) {
                    return 'da_xu_ly_truoc_do';
                }

                $kq = $this->apDung($sk, $dsHoan);

                $sk->trang_thai_xu_ly = SuKienWebhookStripe::DA_XU_LY;
                $sk->so_lan_xu_ly++;
                $sk->ma_thanh_toan = $kq['ma_thanh_toan'] ?? $sk->ma_thanh_toan;
                $sk->ket_qua_xu_ly = $kq['ket_qua'];
                $sk->thong_bao_loi = null;
                $sk->ngay_xu_ly = now();
                $sk->save();

                return $kq['ket_qua'];
            });
        } catch (Throwable $e) {
            report($e);
            SuKienWebhookStripe::query()->whereKey($maSuKien)
                ->where('trang_thai_xu_ly', '<>', SuKienWebhookStripe::DA_XU_LY)
                ->update([
                    'trang_thai_xu_ly' => SuKienWebhookStripe::THAT_BAI,
                    'so_lan_xu_ly' => DB::raw('so_lan_xu_ly + 1'),
                    'thong_bao_loi' => mb_substr(class_basename($e).': '.$e->getMessage(), 0, 1000),
                    'ngay_xu_ly' => now(),
                ]);

            return 'loi';
        }
    }

    /** Quản trị yêu cầu xử lý lại một sự kiện đã xác minh (A11-11, BE-DQ-5). */
    public function xuLyLai(SuKienWebhookStripe $sk, int $maNguoiYeuCau): string
    {
        if ($sk->trang_thai_xu_ly === SuKienWebhookStripe::DA_XU_LY) {
            throw new LoiThanhToan(409, 'DA_XU_LY', 'Sự kiện đã xử lý xong, không cần xử lý lại.');
        }

        SuKienWebhookStripe::query()->whereKey($sk->ma_su_kien)->update([
            'so_lan_yeu_cau_xu_ly_lai' => DB::raw('so_lan_yeu_cau_xu_ly_lai + 1'),
            'ma_nguoi_yeu_cau_xu_ly_lai' => $maNguoiYeuCau,
            'ngay_yeu_cau_xu_ly_lai' => now(),
        ]);

        return $this->xuLy($sk->ma_su_kien);
    }

    private function apDung(SuKienWebhookStripe $sk, ?array $dsHoan): array
    {
        $doiTuong = $sk->du_lieu_su_kien['data']['object'] ?? [];

        switch ($sk->loai_su_kien) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
            case 'checkout.session.expired':
                return $this->ketQua->apDungPhien($doiTuong, null, $sk->ma_su_kien);

            case 'checkout.session.async_payment_failed':
                return $this->ketQua->apDungPhien($doiTuong, ThanhToan::THAT_BAI, $sk->ma_su_kien);

            case 'refund.created':
            case 'refund.updated':
            case 'refund.failed':
                return $this->hoanTien->apDungHoan($doiTuong, $sk->ma_su_kien);

            case 'charge.refunded':
                $maThanhToan = null;
                foreach ($dsHoan ?? [] as $hoan) {
                    $maThanhToan = $this->hoanTien->apDungHoan($hoan, $sk->ma_su_kien)['ma_thanh_toan'] ?? $maThanhToan;
                }

                return ['ket_qua' => 'dong_bo_hoan', 'ma_thanh_toan' => $maThanhToan];

            default:
                return ['ket_qua' => 'bo_qua_loai_khong_dung', 'ma_thanh_toan' => null];
        }
    }

    /** charge.refunded không luôn kèm danh sách refunds: đọc lại theo payment intent. */
    private function layDsHoanChoCharge(int $maSuKien): array
    {
        $doiTuong = SuKienWebhookStripe::query()->findOrFail($maSuKien)->du_lieu_su_kien['data']['object'] ?? [];
        $pi = $doiTuong['payment_intent'] ?? null;
        if (! is_string($pi)) {
            return $doiTuong['refunds']['data'] ?? [];
        }

        return $this->stripe->dsHoanTheoPaymentIntent($pi);
    }
}
