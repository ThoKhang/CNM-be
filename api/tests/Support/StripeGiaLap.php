<?php

namespace Tests\Support;

use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;

/**
 * Mô phỏng Stripe trong bộ nhớ, giữ đúng hai hành vi quan trọng:
 * - cùng Idempotency-Key trả lại cùng đối tượng, không tạo mới;
 * - mất phản hồi sau khi Stripe đã tạo (matPhanHoiLanToi) để thử đối soát.
 */
class StripeGiaLap implements CongStripe
{
    /** @var array<string, array> */
    public array $phien = [];

    /** @var array<string, array> */
    public array $hoan = [];

    /** @var array<string, array{loai: string, id: string, tham_so: array}> */
    public array $theoKhoa = [];

    public int $soLanTaoPhienThat = 0;

    public int $soLanTaoHoanThat = 0;

    public int $soLanGoi = 0;

    /** 'ket_noi' (trước khi Stripe nhận), 'tu_choi' (tham số sai), hoặc LoiYeuCauStripe::XAC_THUC, TRUNG_KHOA */
    public ?string $loiLanToi = null;

    /** Stripe tạo xong nhưng phản hồi bị mất. */
    public bool $matPhanHoiLanToi = false;

    public string $trangThaiHoanMacDinh = 'pending';

    private int $dem = 0;

    public function daCauHinh(): bool
    {
        return true;
    }

    public function taoPhien(array $thamSo, string $khoaChongLap): array
    {
        $this->truocKhiGoi();
        if (isset($this->theoKhoa[$khoaChongLap])) {
            return $this->sauKhiTao($this->phien[$this->theoKhoa[$khoaChongLap]['id']]);
        }

        $id = 'cs_test_'.(++$this->dem).'_'.bin2hex(random_bytes(4));
        $dong = $thamSo['line_items'][0];
        $this->phien[$id] = [
            'id' => $id,
            'object' => 'checkout.session',
            'status' => 'open',
            'payment_status' => 'unpaid',
            'amount_total' => $dong['price_data']['unit_amount'] * $dong['quantity'],
            'currency' => $dong['price_data']['currency'],
            'client_reference_id' => $thamSo['client_reference_id'] ?? null,
            'metadata' => $thamSo['metadata'] ?? [],
            'expires_at' => $thamSo['expires_at'],
            'url' => 'https://checkout.stripe.test/c/pay/'.$id,
            'payment_intent' => null,
        ];
        $this->theoKhoa[$khoaChongLap] = ['loai' => 'phien', 'id' => $id, 'tham_so' => $thamSo];
        $this->soLanTaoPhienThat++;

        return $this->sauKhiTao($this->phien[$id]);
    }

    public function layPhien(string $maPhien): array
    {
        $this->truocKhiGoi();
        $p = $this->phien[$maPhien] ?? throw new LoiYeuCauStripe('No such checkout.session', 'resource_missing');
        if (is_string($p['payment_intent'])) {
            $p['payment_intent'] = ['id' => $p['payment_intent'], 'status' => $p['_pi_status'] ?? 'succeeded', 'latest_charge' => ['id' => 'ch_'.substr($p['payment_intent'], 3)]];
        }
        unset($p['_pi_status']);

        return $p;
    }

    public function hetHanPhien(string $maPhien): array
    {
        $this->truocKhiGoi();
        if (($this->phien[$maPhien]['status'] ?? null) !== 'open') {
            throw new LoiYeuCauStripe('Only open sessions can be expired.', 'checkout_session_not_open');
        }
        $this->phien[$maPhien]['status'] = 'expired';

        return $this->layPhienKhongDem($maPhien);
    }

    public function taoHoan(array $thamSo, string $khoaChongLap): array
    {
        $this->truocKhiGoi();
        if (isset($this->theoKhoa[$khoaChongLap])) {
            return $this->sauKhiTao($this->hoan[$this->theoKhoa[$khoaChongLap]['id']]);
        }
        $id = 're_test_'.(++$this->dem).'_'.bin2hex(random_bytes(4));
        $this->hoan[$id] = [
            'id' => $id,
            'object' => 'refund',
            'amount' => $thamSo['amount'],
            'currency' => 'vnd',
            'payment_intent' => $thamSo['payment_intent'],
            'metadata' => $thamSo['metadata'] ?? [],
            'status' => $this->trangThaiHoanMacDinh,
        ];
        $this->theoKhoa[$khoaChongLap] = ['loai' => 'hoan', 'id' => $id, 'tham_so' => $thamSo];
        $this->soLanTaoHoanThat++;

        return $this->sauKhiTao($this->hoan[$id]);
    }

    public function layHoan(string $maHoan): array
    {
        $this->truocKhiGoi();

        return $this->hoan[$maHoan] ?? throw new LoiYeuCauStripe('No such refund', 'resource_missing');
    }

    public function dsHoanTheoPaymentIntent(string $maPaymentIntent): array
    {
        $this->truocKhiGoi();

        return array_values(array_filter($this->hoan, fn ($h) => $h['payment_intent'] === $maPaymentIntent));
    }

    // ---- Điều khiển kịch bản ----

    /** Khách trả thành công trên trang Stripe. */
    public function traTien(string $maPhien, ?int $soTien = null, ?array $metadata = null): array
    {
        $p = &$this->phien[$maPhien];
        $p['status'] = 'complete';
        $p['payment_status'] = 'paid';
        $p['payment_intent'] ??= 'pi_'.substr($maPhien, 8);
        if ($soTien !== null) {
            $p['amount_total'] = $soTien;
        }
        if ($metadata !== null) {
            $p['metadata'] = $metadata + $p['metadata'];
        }

        return $this->doiTuongWebhook($maPhien);
    }

    /** Thanh toán bất đồng bộ: hoàn tất phiên nhưng chưa có tiền. */
    public function hoanTatChuaThu(string $maPhien): array
    {
        $p = &$this->phien[$maPhien];
        $p['status'] = 'complete';
        $p['payment_status'] = 'unpaid';
        $p['payment_intent'] ??= 'pi_'.substr($maPhien, 8);
        $p['_pi_status'] = 'processing';

        return $this->doiTuongWebhook($maPhien);
    }

    public function hetHan(string $maPhien): array
    {
        $this->phien[$maPhien]['status'] = 'expired';

        return $this->doiTuongWebhook($maPhien);
    }

    public function datTrangThaiHoan(string $maHoan, string $status, ?string $lyDo = null): array
    {
        $this->hoan[$maHoan]['status'] = $status;
        if ($lyDo) {
            $this->hoan[$maHoan]['failure_reason'] = $lyDo;
        }

        return $this->hoan[$maHoan];
    }

    /** Ảnh chụp phiên như trong payload webhook (payment_intent là chuỗi). */
    public function doiTuongWebhook(string $maPhien): array
    {
        $p = $this->phien[$maPhien];
        unset($p['_pi_status']);

        return $p;
    }

    private function layPhienKhongDem(string $maPhien): array
    {
        $this->soLanGoi--;

        return $this->layPhien($maPhien);
    }

    private function truocKhiGoi(): void
    {
        $this->soLanGoi++;
        if ($this->loiLanToi !== null) {
            $loi = $this->loiLanToi;
            $this->loiLanToi = null;
            throw match ($loi) {
                'ket_noi' => new LoiKetNoiStripe('Mất kết nối giả lập'),
                'tu_choi' => new LoiYeuCauStripe('Stripe từ chối giả lập', 'parameter_invalid'),
                default => new LoiYeuCauStripe('Stripe từ chối giả lập: '.$loi, null, $loi),
            };
        }
    }

    private function sauKhiTao(array $doiTuong): array
    {
        if ($this->matPhanHoiLanToi) {
            $this->matPhanHoiLanToi = false;
            throw new LoiKetNoiStripe('Timeout sau khi Stripe đã tạo (giả lập)');
        }

        return $doiTuong;
    }
}
