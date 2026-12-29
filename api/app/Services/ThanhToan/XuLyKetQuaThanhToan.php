<?php

namespace App\Services\ThanhToan;

use App\Contracts\DonHangThanhToan;
use App\Models\CanhBaoDoiSoat;
use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Services\ThanhToan\Stripe\CongStripe;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Áp trạng thái một Checkout Session (từ webhook hoặc đối soát) vào thanh_toan.
 *
 * Bất biến:
 * - Chỉ chuyển theo ThanhToan::coTheChuyen, nên sự kiện trùng hoặc đến sai thứ tự không làm lùi trạng thái.
 * - Chỉ chốt (la_giao_dich_chot = 1) khi khớp đơn, số tiền, tiền tệ và CH nhận tiền; mỗi đơn tối đa một lần chốt.
 * - Tiền đến sau khi đơn đã hủy hoặc đã chốt bằng lần khác được ghi là đã thu nhưng không chốt, kèm cảnh báo.
 */
class XuLyKetQuaThanhToan
{
    public function __construct(
        private readonly DonHangThanhToan $donHang,
        private readonly CongStripe $stripe,
    ) {}

    /**
     * @param  string|null  $goiY  ThanhToan::THAT_BAI khi sự kiện là checkout.session.async_payment_failed
     * @return array{ket_qua: string, ma_thanh_toan: int|null}
     */
    public function apDungPhien(array $phien, ?string $goiY = null, ?int $maSuKien = null): array
    {
        $maThanhToan = $this->timThanhToan($phien);
        if ($maThanhToan === null) {
            CanhBaoDoiSoat::ghi('khong_tim_thay_thanh_toan', (string) ($phien['id'] ?? 'khong_ro'),
                'Stripe gửi phiên không khớp lần thanh toán nào trong DB.',
                ['ma_su_kien' => $maSuKien],
                ['ma_phien_stripe' => $phien['id'] ?? null, 'metadata' => $phien['metadata'] ?? null]);

            return ['ket_qua' => 'khong_tim_thay', 'ma_thanh_toan' => null];
        }

        $maDonHang = (int) ThanhToan::query()->whereKey($maThanhToan)->value('ma_don_hang');

        $ketQua = DB::transaction(function () use ($phien, $goiY, $maSuKien, $maThanhToan, $maDonHang) {
            $don = DonHang::query()->whereKey($maDonHang)->lockForUpdate()->firstOrFail();
            $tt = ThanhToan::query()->whereKey($maThanhToan)->lockForUpdate()->firstOrFail();

            $this->ganMaStripe($tt, $phien);

            $truoc = $tt->trang_thai_thanh_toan;
            $dich = $this->trangThaiDich($phien, $goiY);

            if ($dich === null || $dich === $truoc) {
                $tt->save();

                return ['ket_qua' => 'khong_doi', 'ma_thanh_toan' => $tt->ma_thanh_toan];
            }

            // HOAN_TIEN → DA_THANH_TOAN chỉ dành cho hoàn thất bại, không bao giờ do phiên gây ra.
            if ($truoc === ThanhToan::HOAN_TIEN || ! ThanhToan::coTheChuyen($truoc, $dich)) {
                $tt->save();

                return ['ket_qua' => 'bo_qua_khong_lui', 'ma_thanh_toan' => $tt->ma_thanh_toan];
            }

            $tt->trang_thai_thanh_toan = $dich;
            $ketQua = 'cap_nhat_'.$dich;

            if ($dich === ThanhToan::DA_THANH_TOAN) {
                $tt->thoi_gian_thanh_toan ??= now();
                $ketQua = $this->chotNeuHopLe($don, $tt, $phien, $truoc, $maSuKien);
            } elseif ($dich === ThanhToan::THAT_BAI) {
                $tt->thong_bao_loi = 'Stripe báo thanh toán không thành công.';
            } elseif ($dich === ThanhToan::HET_HAN) {
                $tt->thong_bao_loi = null;
                // Sau khi mất phản hồi, chỉ gỡ chặn khi chính phiên đó đã hết hạn và chưa thu tiền.
                if ($tt->trang_thai_doi_soat === 'chua_ro' && ($phien['payment_status'] ?? null) === 'unpaid'
                    && $tt->ma_phien_stripe !== null && $tt->ma_phien_stripe === ($phien['id'] ?? null)) {
                    $tt->trang_thai_doi_soat = 'khop';
                    $tt->ngay_doi_soat = now();
                }
            }

            $tt->save();

            return ['ket_qua' => $ketQua, 'ma_thanh_toan' => $tt->ma_thanh_toan];
        });

        if ($ketQua['ket_qua'] === 'da_chot') {
            // Đơn đã có lần thu hợp lệ: đóng các phiên khác còn mở để khách không trả lần hai.
            DB::afterCommit(fn () => $this->dongPhienKhac($maDonHang, $maThanhToan));
        }

        return $ketQua;
    }

    public function timThanhToan(array $phien): ?int
    {
        $maPhien = $phien['id'] ?? null;
        if (is_string($maPhien)) {
            $id = ThanhToan::query()->where('ma_phien_stripe', $maPhien)->value('ma_thanh_toan');
            if ($id !== null) {
                return (int) $id;
            }
        }

        // Webhook có thể đến trước khi BE kịp lưu mã phiên trả về từ Stripe.
        $meta = (string) ($phien['metadata']['ma_thanh_toan'] ?? '');
        if ($meta !== '' && ctype_digit($meta)) {
            $tt = ThanhToan::query()->whereKey((int) $meta)->first(['ma_thanh_toan', 'ma_phien_stripe']);
            if ($tt && $tt->ma_phien_stripe === null) {
                return (int) $tt->ma_thanh_toan;
            }
        }

        return null;
    }

    public function trangThaiDich(array $phien, ?string $goiY = null): ?string
    {
        $status = $phien['status'] ?? null;
        $paymentStatus = $phien['payment_status'] ?? null;

        if ($status === 'complete' && in_array($paymentStatus, ['paid', 'no_payment_required'], true)) {
            return ThanhToan::DA_THANH_TOAN;
        }
        if ($goiY === ThanhToan::THAT_BAI) {
            return ThanhToan::THAT_BAI;
        }
        if ($status === 'expired') {
            return ThanhToan::HET_HAN;
        }
        if ($status === 'complete') {
            $pi = $phien['payment_intent'] ?? null;
            $piStatus = is_array($pi) ? ($pi['status'] ?? null) : null;

            return match ($piStatus) {
                'succeeded' => ThanhToan::DA_THANH_TOAN,
                'requires_payment_method', 'canceled' => ThanhToan::THAT_BAI,
                default => ThanhToan::DANG_XU_LY, // thanh toán bất đồng bộ đang chờ
            };
        }

        return null; // open: chưa có kết quả
    }

    private function ganMaStripe(ThanhToan $tt, array $phien): void
    {
        if ($tt->ma_phien_stripe === null && is_string($phien['id'] ?? null)) {
            $tt->ma_phien_stripe = $phien['id'];
        }

        $pi = $phien['payment_intent'] ?? null;
        $maPi = is_array($pi) ? ($pi['id'] ?? null) : $pi;
        if ($tt->ma_payment_intent_stripe === null && is_string($maPi)) {
            $tt->ma_payment_intent_stripe = $maPi;
        }

        $charge = is_array($pi) ? ($pi['latest_charge'] ?? null) : null;
        $maCharge = is_array($charge) ? ($charge['id'] ?? null) : $charge;
        if ($tt->ma_charge_stripe === null && is_string($maCharge)) {
            $tt->ma_charge_stripe = $maCharge;
        }

        if ($tt->het_han_phien === null && is_int($phien['expires_at'] ?? null)) {
            $tt->het_han_phien = Carbon::createFromTimestamp($phien['expires_at']);
        }
        if ($tt->duong_dan_thanh_toan === null && is_string($phien['url'] ?? null)) {
            $tt->duong_dan_thanh_toan = $phien['url'];
        }
    }

    private function chotNeuHopLe(DonHang $don, ThanhToan $tt, array $phien, string $truoc, ?int $maSuKien): string
    {
        $thamChieu = ['ma_thanh_toan' => $tt->ma_thanh_toan, 'ma_don_hang' => $don->ma_don_hang, 'ma_su_kien' => $maSuKien];
        $khoa = (string) $tt->ma_thanh_toan;
        $tt->ngay_doi_soat = now();

        $soTienStripe = $phien['amount_total'] ?? null;
        $tienTeStripe = strtolower((string) ($phien['currency'] ?? ''));
        $donStripe = (string) ($phien['metadata']['ma_don_hang'] ?? $phien['client_reference_id'] ?? '');
        $chiTiet = [
            'so_tien_db' => $tt->so_tien, 'so_tien_stripe' => $soTienStripe,
            'tien_te_stripe' => $tienTeStripe, 'ma_don_hang_stripe' => $donStripe,
        ];

        $lech = false;
        if (! is_int($soTienStripe) || $soTienStripe !== (int) $tt->so_tien) {
            CanhBaoDoiSoat::ghi('lech_so_tien', $khoa, 'Số tiền Stripe khác số tiền của lần thanh toán.', $thamChieu, $chiTiet);
            $lech = true;
        }
        if ($tienTeStripe !== 'vnd') {
            CanhBaoDoiSoat::ghi('lech_tien_te', $khoa, 'Tiền tệ Stripe không phải VND.', $thamChieu, $chiTiet);
            $lech = true;
        }
        if ($donStripe !== (string) $tt->ma_don_hang) {
            CanhBaoDoiSoat::ghi('lech_don_hang', $khoa, 'Phiên Stripe gắn với đơn khác.', $thamChieu, $chiTiet);
            $lech = true;
        }
        if ($lech) {
            $tt->trang_thai_doi_soat = 'lech';

            return 'da_thu_lech';
        }

        $daCoChot = ThanhToan::query()
            ->where('ma_don_hang', $don->ma_don_hang)
            ->where('la_giao_dich_chot', true)
            ->whereKeyNot($tt->ma_thanh_toan)
            ->exists();
        if ($daCoChot) {
            CanhBaoDoiSoat::ghi('thu_trung', $khoa, 'Đơn đã có lần thu được chốt, khoản này cần hoàn.', $thamChieu, $chiTiet);
            $tt->trang_thai_doi_soat = 'lech';

            return 'thu_trung';
        }

        $nhan = $this->donHang->xacNhanDaThu(
            (int) $don->ma_don_hang, (int) $tt->ma_thanh_toan, (int) $tt->so_tien, 'VND', $tt->thoi_gian_thanh_toan,
        );
        if (! $nhan) {
            CanhBaoDoiSoat::ghi('tien_den_muon', $khoa,
                'Tiền về khi đơn ở trạng thái '.$don->trang_thai_don_hang.'. Không mở lại đơn, cần quyết định hoàn.',
                $thamChieu, $chiTiet + ['trang_thai_don_hang' => $don->trang_thai_don_hang, 'trang_thai_thanh_toan_truoc' => $truoc]);
            $tt->trang_thai_doi_soat = 'lech';

            return 'tien_den_muon';
        }

        $tt->la_giao_dich_chot = true;
        $tt->trang_thai_doi_soat = 'khop';
        $tt->thong_bao_loi = null;

        ThongBaoThanhToan::ghiMotLan(ThongBaoThanhToan::DA_THU, (int) $tt->ma_thanh_toan, (int) $don->ma_don_hang, (int) $tt->ma_thanh_toan, [
            'ma_hien_thi_don_hang' => $don->ma_hien_thi_don_hang,
            'ma_nguoi_dung' => (string) $don->ma_nguoi_dung,
            'so_tien' => (int) $tt->so_tien,
            'don_vi_tien_te' => 'VND',
            'thoi_gian_thanh_toan' => $tt->thoi_gian_thanh_toan?->toIso8601String(),
        ]);

        return 'da_chot';
    }

    private function dongPhienKhac(int $maDonHang, int $maThanhToanChot): void
    {
        $khac = ThanhToan::query()
            ->where('ma_don_hang', $maDonHang)
            ->whereKeyNot($maThanhToanChot)
            ->whereIn('trang_thai_thanh_toan', ThanhToan::DANG_MO)
            ->whereNotNull('ma_phien_stripe')
            ->get();

        foreach ($khac as $tt) {
            try {
                $this->apDungPhien($this->stripe->hetHanPhien($tt->ma_phien_stripe));
            } catch (Throwable $e) {
                report($e); // Lệnh quét sẽ đối soát lại phiên này.
            }
        }
    }
}
