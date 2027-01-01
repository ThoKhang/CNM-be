<?php

namespace App\Services\ThanhToan;

use App\Models\CanhBaoDoiSoat;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Models\YeuCauHoanTien;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Hoàn tiền toàn phần (BE-DQ-4, A11-07, A11-08, H02-08) và hợp đồng CH → DQ deNghiHoan.
 *
 * Chống hoàn trùng ba lớp: khóa yêu cầu (UNIQUE khoa_yeu_cau), khóa dòng thanh_toan khi tạo,
 * và UNIQUE trên cột sinh ma_thanh_toan_hieu_luc. Gọi Stripe ngoài transaction với
 * Idempotency-Key theo mã yêu cầu nên gửi lại không tạo khoản hoàn thứ hai.
 */
class HoanTienService
{
    public function __construct(private readonly CongStripe $stripe) {}

    /** @return array{0: int, 1: YeuCauHoanTien} */
    public function deNghiHoan(int $maThanhToan, string $khoa, string $lyDo, string $nguon = 'quan_tri', ?int $maNguoiYeuCau = null, bool $guiNgay = true): array
    {
        try {
            [$yeuCau, $moi] = DB::transaction(function () use ($maThanhToan, $khoa, $lyDo, $nguon, $maNguoiYeuCau) {
                $tt = ThanhToan::query()->whereKey($maThanhToan)->lockForUpdate()->first();
                if (! $tt) {
                    throw new LoiThanhToan(404, 'KHONG_TIM_THAY', 'Không tìm thấy giao dịch.');
                }

                $theoKhoa = YeuCauHoanTien::query()->where('khoa_yeu_cau', $khoa)->first();
                if ($theoKhoa) {
                    if ((int) $theoKhoa->ma_thanh_toan !== $maThanhToan) {
                        throw new LoiThanhToan(409, 'KHOA_TRUNG_NOI_DUNG_KHAC', 'Khóa yêu cầu đã dùng cho giao dịch khác.');
                    }

                    return [$theoKhoa, false];
                }

                if ($tt->trang_thai_thanh_toan !== ThanhToan::DA_THANH_TOAN || $tt->ma_payment_intent_stripe === null) {
                    throw new LoiThanhToan(409, 'SAI_TRANG_THAI', 'Chỉ hoàn được giao dịch đã thu và có mã Stripe.', [
                        'trang_thai_thanh_toan' => $tt->trang_thai_thanh_toan,
                    ]);
                }

                $dangCo = YeuCauHoanTien::query()
                    ->where('ma_thanh_toan', $maThanhToan)
                    ->whereIn('trang_thai_hoan', YeuCauHoanTien::HIEU_LUC)
                    ->first();
                if ($dangCo) {
                    throw new LoiThanhToan(409, 'DA_CO_YEU_CAU_HOAN', 'Giao dịch đã có yêu cầu hoàn đang xử lý hoặc đã hoàn.', [
                        'ma_yeu_cau_hoan' => (string) $dangCo->ma_yeu_cau_hoan,
                    ]);
                }

                $yeuCau = YeuCauHoanTien::query()->create([
                    'ma_thanh_toan' => $maThanhToan,
                    'khoa_yeu_cau' => $khoa,
                    'so_tien' => $tt->so_tien,
                    'don_vi_tien_te' => 'VND',
                    'trang_thai_hoan' => YeuCauHoanTien::CHO_GUI,
                    'ly_do' => mb_substr($lyDo, 0, 255),
                    'nguon_yeu_cau' => $nguon,
                    'ma_nguoi_yeu_cau' => $maNguoiYeuCau,
                ]);

                return [$yeuCau, true];
            });
        } catch (UniqueConstraintViolationException) {
            // Lớp cuối: yêu cầu song song khác đã chiếm chỗ.
            $theoKhoa = YeuCauHoanTien::query()->where('khoa_yeu_cau', $khoa)->first();
            if ($theoKhoa && (int) $theoKhoa->ma_thanh_toan === $maThanhToan) {
                return [200, $theoKhoa];
            }
            throw new LoiThanhToan(409, 'DA_CO_YEU_CAU_HOAN', 'Giao dịch đã có yêu cầu hoàn đang xử lý hoặc đã hoàn.');
        }

        if ($guiNgay && $yeuCau->trang_thai_hoan === YeuCauHoanTien::CHO_GUI) {
            $yeuCau = $this->guiStripe($yeuCau);
        }

        return [$moi ? 201 : 200, $yeuCau];
    }

    /** Gửi (hoặc gửi lại) yêu cầu sang Stripe với cùng khóa chống lặp. */
    public function guiStripe(YeuCauHoanTien $yeuCau): YeuCauHoanTien
    {
        $tt = ThanhToan::query()->findOrFail($yeuCau->ma_thanh_toan);
        YeuCauHoanTien::query()->whereKey($yeuCau->getKey())->increment('so_lan_gui');
        $guiLai = (int) YeuCauHoanTien::query()->whereKey($yeuCau->getKey())->value('so_lan_gui') > 1;

        try {
            $hoan = $this->stripe->taoHoan([
                'payment_intent' => $tt->ma_payment_intent_stripe,
                'amount' => (int) $yeuCau->so_tien,
                'reason' => 'requested_by_customer',
                'metadata' => [
                    'ma_yeu_cau_hoan' => (string) $yeuCau->ma_yeu_cau_hoan,
                    'ma_thanh_toan' => (string) $tt->ma_thanh_toan,
                    'ma_don_hang' => (string) $tt->ma_don_hang,
                ],
            ], 'hoan-tien-'.$yeuCau->ma_yeu_cau_hoan);
        } catch (LoiKetNoiStripe $e) {
            $this->datTrangThai($yeuCau->getKey(), YeuCauHoanTien::CAN_KIEM_TRA, 'Chưa nhận phản hồi Stripe, sẽ đối soát lại.');

            return $yeuCau->refresh();
        } catch (LoiYeuCauStripe $e) {
            // Lần gửi trước có thể đã hoàn tiền. Lời từ chối này không nói gì về lần đó nên chưa được ghi thất bại.
            if ($e->loai === LoiYeuCauStripe::TRUNG_KHOA || ($e->loai === LoiYeuCauStripe::XAC_THUC && $guiLai)) {
                $this->datTrangThai($yeuCau->getKey(), YeuCauHoanTien::CAN_KIEM_TRA, 'Stripe từ chối tra lại yêu cầu đã gửi, cần đối soát.');

                return $yeuCau->refresh();
            }

            $this->datTrangThai($yeuCau->getKey(), YeuCauHoanTien::THAT_BAI, 'Stripe từ chối hoàn: '.$e->getMessage());
            CanhBaoDoiSoat::ghi('hoan_that_bai', (string) $yeuCau->ma_yeu_cau_hoan, 'Stripe từ chối yêu cầu hoàn.',
                ['ma_thanh_toan' => $tt->ma_thanh_toan, 'ma_don_hang' => $tt->ma_don_hang], ['ma_loi' => $e->maLoiStripe]);

            return $yeuCau->refresh();
        }

        $this->apDungHoan($hoan);

        return $yeuCau->refresh();
    }

    /**
     * Áp trạng thái một Refund của Stripe (từ phản hồi, webhook refund.* hoặc đối soát).
     * Thứ bậc chỉ tăng nên sự kiện lặp hoặc đảo thứ tự cho cùng kết quả cuối.
     */
    public function apDungHoan(array $hoan, ?int $maSuKien = null): array
    {
        $yeuCauId = $this->timYeuCau($hoan);
        if ($yeuCauId === null) {
            return $this->ghiHoanNgoaiHeThong($hoan, $maSuKien);
        }

        $maThanhToan = (int) YeuCauHoanTien::query()->whereKey($yeuCauId)->value('ma_thanh_toan');

        return DB::transaction(function () use ($hoan, $yeuCauId, $maThanhToan) {
            $tt = ThanhToan::query()->whereKey($maThanhToan)->lockForUpdate()->firstOrFail();
            $yc = YeuCauHoanTien::query()->whereKey($yeuCauId)->lockForUpdate()->firstOrFail();

            if ($yc->ma_hoan_stripe === null && is_string($hoan['id'] ?? null)) {
                $yc->ma_hoan_stripe = $hoan['id'];
            }

            $dich = YeuCauHoanTien::trangThaiTuStripe($hoan['status'] ?? null);
            $truoc = $yc->trang_thai_hoan;
            if ($dich === null || $dich === $truoc || YeuCauHoanTien::THU_BAC[$dich] < YeuCauHoanTien::THU_BAC[$truoc]) {
                $yc->save();

                return ['ket_qua' => $dich === $truoc ? 'khong_doi' : 'bo_qua_khong_lui', 'ma_thanh_toan' => $maThanhToan];
            }

            $yc->trang_thai_hoan = $dich;
            $yc->thong_bao_loi = $dich === YeuCauHoanTien::THAT_BAI
                ? mb_substr('Stripe báo hoàn thất bại: '.($hoan['failure_reason'] ?? $hoan['status'] ?? ''), 0, 1000)
                : null;
            if (in_array($dich, [YeuCauHoanTien::THANH_CONG, YeuCauHoanTien::THAT_BAI], true)) {
                $yc->ngay_hoan_tat = now();
            }
            $yc->save();

            $duLieu = [
                'ma_yeu_cau_hoan' => (string) $yc->ma_yeu_cau_hoan,
                'so_tien' => (int) $yc->so_tien,
                'don_vi_tien_te' => 'VND',
                'trang_thai_hoan' => $dich,
            ];

            // Hoàn một phần (chỉ có thể từ Dashboard) không đổi trạng thái lần thu, chỉ vào số liệu hoàn.
            if ($dich === YeuCauHoanTien::THANH_CONG && $tt->trang_thai_thanh_toan === ThanhToan::DA_THANH_TOAN
                && (int) $yc->so_tien >= (int) $tt->so_tien) {
                $tt->trang_thai_thanh_toan = ThanhToan::HOAN_TIEN;
                // Đã trả đủ tiền: khoản thu trùng hoặc đến muộn không còn chặn hủy đơn và rời danh sách bất thường.
                $tt->trang_thai_doi_soat = 'khop';
                $tt->save();
                CanhBaoDoiSoat::dongSauHoan((int) $tt->ma_thanh_toan, $yc->ma_nguoi_yeu_cau !== null ? (int) $yc->ma_nguoi_yeu_cau : null);
                ThongBaoThanhToan::ghiMotLan(ThongBaoThanhToan::HOAN_THANH_CONG, (int) $yc->ma_yeu_cau_hoan, (int) $tt->ma_don_hang, (int) $tt->ma_thanh_toan, $duLieu);
            }

            if ($dich === YeuCauHoanTien::THAT_BAI) {
                if ($tt->trang_thai_thanh_toan === ThanhToan::HOAN_TIEN) {
                    // Stripe chuyển succeeded → failed: tiền chưa thực sự về khách.
                    $tt->trang_thai_thanh_toan = ThanhToan::DA_THANH_TOAN;
                    if (! $tt->la_giao_dich_chot) {
                        $tt->trang_thai_doi_soat = 'lech';
                        CanhBaoDoiSoat::moLaiThuLech((int) $tt->ma_thanh_toan);
                    }
                    $tt->save();
                }
                CanhBaoDoiSoat::ghi('hoan_that_bai', (string) $yc->ma_yeu_cau_hoan, 'Hoàn tiền thất bại, cần xử lý lại.',
                    ['ma_thanh_toan' => $tt->ma_thanh_toan, 'ma_don_hang' => $tt->ma_don_hang], ['ly_do' => $hoan['failure_reason'] ?? null]);
                ThongBaoThanhToan::ghiMotLan(ThongBaoThanhToan::HOAN_THAT_BAI, (int) $yc->ma_yeu_cau_hoan, (int) $tt->ma_don_hang, (int) $tt->ma_thanh_toan, $duLieu);
            }

            return ['ket_qua' => 'hoan_'.$dich, 'ma_thanh_toan' => $maThanhToan];
        });
    }

    /** Đối soát yêu cầu chưa rõ kết quả: tìm khoản hoàn thật trên Stripe trước khi gửi lại. */
    public function doiSoatYeuCau(YeuCauHoanTien $yeuCau): YeuCauHoanTien
    {
        $tt = ThanhToan::query()->findOrFail($yeuCau->ma_thanh_toan);

        if ($yeuCau->ma_hoan_stripe) {
            $this->apDungHoan($this->stripe->layHoan($yeuCau->ma_hoan_stripe));

            return $yeuCau->refresh();
        }

        foreach ($this->stripe->dsHoanTheoPaymentIntent($tt->ma_payment_intent_stripe) as $hoan) {
            if ((string) ($hoan['metadata']['ma_yeu_cau_hoan'] ?? '') === (string) $yeuCau->ma_yeu_cau_hoan) {
                $this->apDungHoan($hoan);

                return $yeuCau->refresh();
            }
        }

        // Stripe chưa có khoản hoàn nào của yêu cầu này: gửi lại an toàn với cùng khóa.
        return $this->guiStripe($yeuCau->refresh());
    }

    /**
     * Sau khi đồng bộ các khoản hoàn trên Stripe mà yêu cầu vẫn `can_kiem_tra` thì Stripe chưa nhận yêu cầu đó.
     * Gửi lại với cùng khóa chống lặp. Trả 1 khi yêu cầu đã có khoản hoàn trên Stripe.
     */
    public function doiSoatChuaRo(int $maThanhToan): int
    {
        $yeuCau = YeuCauHoanTien::query()
            ->where('ma_thanh_toan', $maThanhToan)
            ->where('trang_thai_hoan', YeuCauHoanTien::CAN_KIEM_TRA)
            ->first();

        return $yeuCau && $this->doiSoatYeuCau($yeuCau)->ma_hoan_stripe !== null ? 1 : 0;
    }

    /** Đồng bộ mọi khoản hoàn của một payment intent (charge.refunded, đối soát giao dịch). */
    public function dongBoTheoPaymentIntent(string $maPaymentIntent, ?int $maSuKien = null): int
    {
        $dem = 0;
        foreach ($this->stripe->dsHoanTheoPaymentIntent($maPaymentIntent) as $hoan) {
            $this->apDungHoan($hoan, $maSuKien);
            $dem++;
        }

        return $dem;
    }

    private function timYeuCau(array $hoan): ?int
    {
        if (is_string($hoan['id'] ?? null)) {
            $id = YeuCauHoanTien::query()->where('ma_hoan_stripe', $hoan['id'])->value('ma_yeu_cau_hoan');
            if ($id !== null) {
                return (int) $id;
            }
        }
        $meta = (string) ($hoan['metadata']['ma_yeu_cau_hoan'] ?? '');
        if ($meta !== '' && ctype_digit($meta)) {
            $yc = YeuCauHoanTien::query()->whereKey((int) $meta)->first(['ma_yeu_cau_hoan', 'ma_hoan_stripe']);
            if ($yc && $yc->ma_hoan_stripe === null) {
                return (int) $yc->ma_yeu_cau_hoan;
            }
        }

        return null;
    }

    /** Hoàn tạo trực tiếp trên Dashboard Stripe: ghi lại để số liệu thu trừ hoàn đúng, kèm cảnh báo. */
    private function ghiHoanNgoaiHeThong(array $hoan, ?int $maSuKien): array
    {
        $pi = $hoan['payment_intent'] ?? null;
        $maPi = is_array($pi) ? ($pi['id'] ?? null) : $pi;
        $tt = is_string($maPi) ? ThanhToan::query()->where('ma_payment_intent_stripe', $maPi)->first() : null;
        if (! $tt || ! is_string($hoan['id'] ?? null)) {
            return ['ket_qua' => 'khong_tim_thay', 'ma_thanh_toan' => null];
        }

        CanhBaoDoiSoat::ghi('hoan_ngoai_he_thong', $hoan['id'], 'Stripe có khoản hoàn không do hệ thống tạo.',
            ['ma_thanh_toan' => $tt->ma_thanh_toan, 'ma_don_hang' => $tt->ma_don_hang, 'ma_su_kien' => $maSuKien],
            ['ma_hoan_stripe' => $hoan['id'], 'so_tien' => $hoan['amount'] ?? null, 'trang_thai' => $hoan['status'] ?? null]);

        $soTien = (int) ($hoan['amount'] ?? 0);
        if ($soTien <= 0) {
            return ['ket_qua' => 'canh_bao_hoan_ngoai', 'ma_thanh_toan' => (int) $tt->ma_thanh_toan];
        }

        try {
            YeuCauHoanTien::query()->create([
                'ma_thanh_toan' => $tt->ma_thanh_toan,
                'khoa_yeu_cau' => 'stripe:'.$hoan['id'],
                'so_tien' => $soTien,
                'don_vi_tien_te' => 'VND',
                'trang_thai_hoan' => YeuCauHoanTien::CHO_GUI,
                'ma_hoan_stripe' => $hoan['id'],
                'ly_do' => 'Hoàn trên Stripe Dashboard',
                'nguon_yeu_cau' => 'stripe',
            ]);
        } catch (UniqueConstraintViolationException) {
            // Đã có yêu cầu hiệu lực khác cho lần thu này: chỉ giữ cảnh báo để quản trị kiểm tra.
            return ['ket_qua' => 'canh_bao_hoan_ngoai', 'ma_thanh_toan' => (int) $tt->ma_thanh_toan];
        }

        return $this->apDungHoan($hoan, $maSuKien);
    }

    private function datTrangThai(int $maYeuCau, string $trangThai, string $loi): void
    {
        YeuCauHoanTien::query()->whereKey($maYeuCau)
            ->whereIn('trang_thai_hoan', [YeuCauHoanTien::CHO_GUI, YeuCauHoanTien::CAN_KIEM_TRA])
            ->update([
                'trang_thai_hoan' => $trangThai,
                'thong_bao_loi' => mb_substr($loi, 0, 1000),
                'ngay_hoan_tat' => $trangThai === YeuCauHoanTien::THAT_BAI ? now() : null,
            ]);
    }
}
