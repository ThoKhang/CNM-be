<?php

namespace App\Console\Commands;

use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Models\YeuCauHoanTien;
use App\Services\ThanhToan\DoiSoatService;
use App\Services\ThanhToan\HoanTienService;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\XuLySuKienStripe;
use Illuminate\Console\Command;
use Throwable;

/**
 * BE-DQ-5, BE-DQ-6 · Phục hồi việc bị bỏ dở:
 * 1. sự kiện đã lưu nhưng chưa xử lý (tiến trình chết sau khi trả 2xx) hoặc lỗi tạm thời;
 * 2. lần thanh toán còn mở đã quá hạn phiên, chưa có mã phiên, hoặc đang chờ thanh toán bất đồng bộ;
 * 3. yêu cầu hoàn chưa gửi, chưa rõ kết quả hoặc còn pending;
 * 4. thông báo đã ghi nhưng chưa phát.
 */
class QuetThanhToan extends Command
{
    protected $signature = 'thanh-toan:quet {--gioi-han=50 : Số bản ghi tối đa mỗi nhóm}';

    protected $description = 'Xử lý lại sự kiện Stripe chờ, đối soát lần thanh toán và hoàn tiền chưa rõ kết quả';

    public function handle(XuLySuKienStripe $suKien, DoiSoatService $doiSoat, HoanTienService $hoanTien): int
    {
        $gioiHan = max(1, (int) $this->option('gioi-han'));
        $toiDa = (int) config('services.stripe.so_lan_xu_ly_toi_da');
        $dem = ['su_kien' => 0, 'thanh_toan' => 0, 'hoan_tien' => 0, 'thong_bao' => 0];

        $dsSuKien = SuKienWebhookStripe::query()
            ->where(fn ($q) => $q
                ->where(fn ($c) => $c->where('trang_thai_xu_ly', SuKienWebhookStripe::CHO_XU_LY)->where('ngay_nhan', '<=', now()->subMinute()))
                ->orWhere(fn ($c) => $c->where('trang_thai_xu_ly', SuKienWebhookStripe::THAT_BAI)->where('so_lan_xu_ly', '<', $toiDa)))
            ->orderBy('thoi_gian_tao_stripe')->orderBy('ma_su_kien')
            ->limit($gioiHan)->pluck('ma_su_kien');
        foreach ($dsSuKien as $ma) {
            $suKien->xuLy((int) $ma);
            $dem['su_kien']++;
        }

        $dsThanhToan = ThanhToan::query()
            ->where(fn ($q) => $q
                ->where(fn ($c) => $c->where('trang_thai_thanh_toan', ThanhToan::CHUA_THANH_TOAN)->where('het_han_phien', '<=', now()->subMinute()))
                ->orWhere(fn ($c) => $c->where('trang_thai_thanh_toan', ThanhToan::CHUA_THANH_TOAN)->whereNull('ma_phien_stripe')->where('ngay_tao', '<=', now()->subMinutes(2)))
                ->orWhere(fn ($c) => $c->where('trang_thai_thanh_toan', ThanhToan::DANG_XU_LY)->where('ngay_cap_nhat', '<=', now()->subMinutes(10)))
                ->orWhere('trang_thai_doi_soat', 'chua_ro'))
            // Giao dịch chưa đối soát hoặc đối soát lâu nhất đi trước, để dòng lỗi lặp lại không chiếm hết lượt quét.
            ->orderBy('ngay_doi_soat')->orderBy('ma_thanh_toan')->limit($gioiHan)->get();
        foreach ($dsThanhToan as $tt) {
            $this->anToan(fn () => $doiSoat->doiSoat($tt));
            $dem['thanh_toan']++;
        }

        $dsHoan = YeuCauHoanTien::query()
            ->where(fn ($q) => $q
                ->whereIn('trang_thai_hoan', [YeuCauHoanTien::CHO_GUI, YeuCauHoanTien::CAN_KIEM_TRA])
                ->orWhere(fn ($c) => $c->where('trang_thai_hoan', YeuCauHoanTien::DANG_XU_LY)->where('ngay_cap_nhat', '<=', now()->subMinutes(5))))
            ->where('ngay_cap_nhat', '<=', now()->subMinute())
            ->orderBy('ma_yeu_cau_hoan')->limit($gioiHan)->get();
        foreach ($dsHoan as $yc) {
            $this->anToan(fn () => $hoanTien->doiSoatYeuCau($yc));
            $dem['hoan_tien']++;
        }

        $dsThongBao = ThongBaoThanhToan::query()
            ->where('trang_thai_phat', 'cho_phat')->where('ngay_tao', '<=', now()->subMinute())
            ->orderBy('ma_thong_bao')->limit($gioiHan)->get();
        foreach ($dsThongBao as $tb) {
            $this->anToan(fn () => ThongBaoThanhToan::phat($tb->loai_thong_bao, (int) $tb->ma_tham_chieu));
            $dem['thong_bao']++;
        }

        $this->info(sprintf('Sự kiện: %d · Thanh toán: %d · Hoàn tiền: %d · Thông báo: %d',
            $dem['su_kien'], $dem['thanh_toan'], $dem['hoan_tien'], $dem['thong_bao']));

        return self::SUCCESS;
    }

    private function anToan(callable $viec): void
    {
        try {
            $viec();
        } catch (LoiKetNoiStripe) {
            // Stripe chưa trả lời: lần quét sau thử lại.
        } catch (Throwable $e) {
            report($e);
        }
    }
}
