<?php

namespace App\Services\ThanhToan;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Support\Facades\DB;

/**
 * Đối soát DB với Stripe theo mã thật (BE-DQ-3, A11-06) và hợp đồng CH → DQ doiSoatTruocHuy.
 * Không giữ khóa DB khi gọi Stripe: đọc Stripe trước, rồi áp kết quả qua XuLyKetQuaThanhToan.
 */
class DoiSoatService
{
    public function __construct(
        private readonly CongStripe $stripe,
        private readonly XuLyKetQuaThanhToan $ketQua,
        private readonly HoanTienService $hoanTien,
        private readonly PhienThanhToanService $phien,
    ) {}

    /** @return array{truoc: array, stripe: array|null, sau: array, ket_qua: string} */
    public function doiSoat(ThanhToan $tt): array
    {
        $truoc = $this->anh($tt);

        if ($tt->ma_phien_stripe === null) {
            return $this->doiSoatKhiChuaCoPhien($tt, $truoc);
        }

        try {
            $phien = $this->stripe->layPhien($tt->ma_phien_stripe);
        } catch (LoiKetNoiStripe) {
            // Giữ dấu lech đã xác định: ghi đè thành chua_ro sẽ làm mất khoản thu cần hoàn khỏi danh sách.
            ThanhToan::query()->whereKey($tt->ma_thanh_toan)->update([
                'trang_thai_doi_soat' => DB::raw("CASE WHEN trang_thai_doi_soat = 'lech' THEN 'lech' ELSE 'chua_ro' END"),
                'ngay_doi_soat' => now(),
            ]);

            return ['truoc' => $truoc, 'stripe' => null, 'sau' => $this->anh($tt->refresh()), 'ket_qua' => 'chua_ro'];
        } catch (LoiYeuCauStripe $e) {
            // Ghi thời điểm đã thử để lượt quét sau ưu tiên giao dịch khác.
            ThanhToan::query()->whereKey($tt->ma_thanh_toan)->update(['ngay_doi_soat' => now()]);
            throw $e;
        }

        $kq = $this->ketQua->apDungPhien($phien);
        $tt->refresh();

        $soHoan = 0;
        if ($tt->ma_payment_intent_stripe && in_array($tt->trang_thai_thanh_toan, [ThanhToan::DA_THANH_TOAN, ThanhToan::HOAN_TIEN], true)) {
            try {
                $soHoan = $this->hoanTien->dongBoTheoPaymentIntent($tt->ma_payment_intent_stripe);
                $soHoan += $this->hoanTien->doiSoatChuaRo((int) $tt->ma_thanh_toan);
            } catch (LoiKetNoiStripe) {
                // Giữ kết quả phần thu, phần hoàn sẽ đối soát lần sau.
            }
        }

        $tt->refresh();
        $capNhat = ['ngay_doi_soat' => now()];
        if ($tt->trang_thai_doi_soat !== 'lech') {
            $capNhat['trang_thai_doi_soat'] = $this->khopVoiStripe($tt, $phien) ? 'khop' : 'lech';
        }
        ThanhToan::query()->whereKey($tt->ma_thanh_toan)->update($capNhat);

        return [
            'truoc' => $truoc,
            'stripe' => $this->tomTatPhien($phien) + ['so_khoan_hoan' => $soHoan],
            'sau' => $this->anh($tt->refresh()),
            'ket_qua' => $kq['ket_qua'],
        ];
    }

    /**
     * Gọi trước khi CH hủy đơn chưa thanh toán. Đóng phiên còn mở trên Stripe để khách không trả sau khi hủy,
     * rồi trả về liệu có an toàn để hủy và trả kho hay không.
     *
     * @return array{co_the_huy: bool, da_thu: list<string>, chua_ro: list<string>}
     */
    public function doiSoatTruocHuy(int $maDonHang): array
    {
        $daThu = [];
        $chuaRo = [];

        foreach (ThanhToan::query()->where('ma_don_hang', $maDonHang)->orderBy('ma_thanh_toan')->get() as $tt) {
            if ($tt->dangMo()) {
                $this->dongPhien($tt);
                $tt->refresh();
            }
            if ($tt->dangMo()) {
                $chuaRo[] = (string) $tt->ma_thanh_toan;
            }
            if ($tt->trang_thai_thanh_toan === ThanhToan::DA_THANH_TOAN) {
                $daThu[] = (string) $tt->ma_thanh_toan;
            }
        }

        return ['co_the_huy' => $daThu === [] && $chuaRo === [], 'da_thu' => $daThu, 'chua_ro' => $chuaRo];
    }

    private function dongPhien(ThanhToan $tt): void
    {
        if ($tt->ma_phien_stripe === null) {
            $this->doiSoat($tt);
            $tt->refresh();
            if ($tt->ma_phien_stripe === null) {
                return;
            }
        }

        try {
            $this->ketQua->apDungPhien($this->stripe->hetHanPhien($tt->ma_phien_stripe));
        } catch (LoiYeuCauStripe) {
            // Phiên đã đóng (đã trả hoặc đã hết hạn): đọc trạng thái thật.
            $this->doiSoat($tt);
        } catch (LoiKetNoiStripe) {
            // Giữ đang mở: CH không được trả kho khi chưa rõ.
        }
    }

    private function doiSoatKhiChuaCoPhien(ThanhToan $tt, array $truoc): array
    {
        $don = DonHang::query()->find($tt->ma_don_hang);

        if ($tt->trang_thai_thanh_toan === ThanhToan::CHUA_THANH_TOAN) {
            // Gửi lại đúng khóa chống lặp: Stripe trả phiên đã tạo (nếu có) thay vì tạo phiên mới.
            try {
                $this->phien->goiStripe($tt, 200);
            } catch (LoiThanhToan) {
                // Stripe từ chối: lần thử đã chuyển that_bai.
            }
            $tt->refresh();

            if ($tt->ma_phien_stripe && $don && $don->trang_thai_don_hang !== DonHang::CHO_THANH_TOAN && $tt->dangMo()) {
                $this->dongPhien($tt);
            }
        }

        $tt->refresh();
        $ketQua = $tt->ma_phien_stripe ? 'da_lay_lai_phien' : 'chua_ro';
        // Webhook hoặc một lượt hủy có thể vừa chốt kết quả trong lúc chờ Stripe.
        ThanhToan::query()->whereKey($tt->ma_thanh_toan)->update([
            'trang_thai_doi_soat' => DB::raw("CASE WHEN ma_phien_stripe IS NULL
                AND trang_thai_thanh_toan IN ('chua_thanh_toan', 'dang_xu_ly')
                AND trang_thai_doi_soat <> 'lech' THEN 'chua_ro' ELSE trang_thai_doi_soat END"),
            'ngay_doi_soat' => now(),
        ]);

        return ['truoc' => $truoc, 'stripe' => null, 'sau' => $this->anh($tt->refresh()), 'ket_qua' => $ketQua];
    }

    private function khopVoiStripe(ThanhToan $tt, array $phien): bool
    {
        // Tiền đã về nhưng không chốt được cho đơn thì chưa khớp cho tới khi hoàn đủ.
        if ($tt->trang_thai_thanh_toan === ThanhToan::DA_THANH_TOAN && ! $tt->la_giao_dich_chot) {
            return false;
        }

        $mongDoi = $this->ketQua->trangThaiDich($phien) ?? ThanhToan::CHUA_THANH_TOAN;
        if ($tt->trang_thai_thanh_toan === ThanhToan::HOAN_TIEN) {
            return $mongDoi === ThanhToan::DA_THANH_TOAN;
        }

        return $mongDoi === $tt->trang_thai_thanh_toan;
    }

    private function anh(ThanhToan $tt): array
    {
        return [
            'trang_thai_thanh_toan' => $tt->trang_thai_thanh_toan,
            'la_giao_dich_chot' => (bool) $tt->la_giao_dich_chot,
            'trang_thai_doi_soat' => $tt->trang_thai_doi_soat,
            'ma_phien_stripe' => $tt->ma_phien_stripe,
            'ma_payment_intent_stripe' => $tt->ma_payment_intent_stripe,
            'ma_charge_stripe' => $tt->ma_charge_stripe,
        ];
    }

    private function tomTatPhien(array $phien): array
    {
        $pi = $phien['payment_intent'] ?? null;

        return [
            'status' => $phien['status'] ?? null,
            'payment_status' => $phien['payment_status'] ?? null,
            'amount_total' => $phien['amount_total'] ?? null,
            'currency' => $phien['currency'] ?? null,
            'payment_intent_status' => is_array($pi) ? ($pi['status'] ?? null) : null,
        ];
    }
}
