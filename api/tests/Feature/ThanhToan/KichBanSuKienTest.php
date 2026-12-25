<?php

namespace Tests\Feature\ThanhToan;

use App\Contracts\DonHangThanhToan;
use App\Models\DonHang;
use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Services\ThanhToan\DonHangThanhToanMacDinh;
use App\Services\ThanhToan\XuLySuKienStripe;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * BE-DQ-T4 · BE-DQ-6: bộ sự kiện trùng, đảo thứ tự, khác ID cùng phiên, lỗi giữa tiếp nhận và xử lý.
 * So trạng thái cuối, số lần thông báo và trạng thái đối soát.
 */
class KichBanSuKienTest extends ThanhToanTestCase
{
    /** @return list<list<int>> */
    private static function hoanVi(array $ds): array
    {
        if (count($ds) <= 1) {
            return [$ds];
        }
        $kq = [];
        foreach ($ds as $i => $x) {
            $con = $ds;
            unset($con[$i]);
            foreach (self::hoanVi(array_values($con)) as $p) {
                $kq[] = array_merge([$x], $p);
            }
        }

        return $kq;
    }

    public function test_moi_thu_tu_cua_bo_su_kien_cho_cung_ket_qua_cuoi(): void
    {
        $ketQuaCuoi = [];

        foreach (self::hoanVi([0, 1, 2, 3]) as $thuTu) {
            $tt = $this->thanhToanMoi();
            $id = $tt->ma_phien_stripe;
            $moPhien = $this->stripe->doiTuongWebhook($id);
            $chuaThu = ['status' => 'complete', 'payment_status' => 'unpaid', 'payment_intent' => 'pi_'.substr($id, 8)] + $moPhien;
            $hetHanCu = ['status' => 'expired'] + $moPhien;
            $daThu = $this->stripe->traTien($id);

            $bo = [
                $this->suKien('checkout.session.completed', $daThu, 'evt_paid_'.$id),
                $this->suKien('checkout.session.async_payment_succeeded', $daThu, 'evt_async_'.$id),
                $this->suKien('checkout.session.completed', $chuaThu, 'evt_unpaid_'.$id),
                $this->suKien('checkout.session.expired', $hetHanCu, 'evt_expired_'.$id),
            ];
            foreach ($thuTu as $i) {
                $this->guiWebhook($bo[$i])->assertOk();
            }
            // Stripe gửi lại sự kiện đầu tiên một lần nữa.
            $this->guiWebhook($bo[$thuTu[0]])->assertOk();

            $tt->refresh();
            $ketQuaCuoi[implode('', $thuTu)] = [
                'trang_thai' => $tt->trang_thai_thanh_toan,
                'chot' => $tt->la_giao_dich_chot,
                'doi_soat' => $tt->trang_thai_doi_soat,
                'don' => DonHang::query()->find($tt->ma_don_hang)->trang_thai_don_hang,
                'thong_bao' => $this->soThongBao($tt->ma_don_hang),
                'lich_su_don' => DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $tt->ma_don_hang)->count(),
                'su_kien_chua_xong' => SuKienWebhookStripe::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->where('trang_thai_xu_ly', '<>', 'da_xu_ly')->count(),
            ];
        }

        $mongDoi = ['trang_thai' => 'da_thanh_toan', 'chot' => true, 'doi_soat' => 'khop', 'don' => 'cho_xac_nhan',
            'thong_bao' => 1, 'lich_su_don' => 1, 'su_kien_chua_xong' => 0];
        $this->assertCount(24, $ketQuaCuoi);
        foreach ($ketQuaCuoi as $thuTu => $kq) {
            $this->assertSame($mongDoi, $kq, "Thứ tự {$thuTu}");
        }
    }

    public function test_loi_giua_tiep_nhan_va_xu_ly_duoc_lenh_quet_phuc_hoi_dung_mot_lan(): void
    {
        $tt = $this->thanhToanMoi();
        $this->app->instance(DonHangThanhToan::class, new class extends DonHangThanhToanMacDinh
        {
            public int $soLan = 0;

            public function xacNhanDaThu(int $maDonHang, int $maThanhToan, int $soTien, string $tienTe, CarbonInterface $thoiDiem): bool
            {
                if ($this->soLan++ === 0) {
                    throw new RuntimeException('Mất kết nối DB giả lập giữa chừng');
                }

                return parent::xacNhanDaThu($maDonHang, $maThanhToan, $soTien, $tienTe, $thoiDiem);
            }
        });
        $this->app->forgetInstance(XuLySuKienStripe::class);

        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_loi_giua'))
            ->assertOk(); // Đã lưu nên vẫn 2xx; Stripe không cần gửi lại.

        $sk = $this->suKienTheoMa('evt_loi_giua');
        $this->assertSame('that_bai', $sk->trang_thai_xu_ly);
        $this->assertSame('chua_thanh_toan', $tt->refresh()->trang_thai_thanh_toan, 'Transaction lỗi được rollback toàn bộ');

        $this->artisan('thanh-toan:quet')->assertSuccessful();
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $sk->refresh();
        $this->assertSame('da_xu_ly', $sk->trang_thai_xu_ly);
        $this->assertSame(2, $sk->so_lan_xu_ly);
        $this->assertTrue($tt->refresh()->la_giao_dich_chot);
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang));
    }

    public function test_su_kien_da_luu_nhung_job_chua_chay_duoc_quet_xu_ly(): void
    {
        $tt = $this->thanhToanMoi();
        $suKien = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_bo_sot');
        $payload = json_encode($suKien);
        $t = time();
        // Chỉ tiếp nhận (như tiến trình bị dừng ngay sau khi trả 2xx), không xử lý.
        [$dong] = app(XuLySuKienStripe::class)->tiepNhan($payload, "t={$t},v1=".hash_hmac('sha256', $t.'.'.$payload, $this->webhookSecret));
        SuKienWebhookStripe::query()->whereKey($dong->ma_su_kien)->update(['ngay_nhan' => now()->subMinutes(3)]);

        $this->assertSame('chua_thanh_toan', $tt->refresh()->trang_thai_thanh_toan);

        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame('da_xu_ly', $dong->refresh()->trang_thai_xu_ly);
        $this->assertTrue($tt->refresh()->la_giao_dich_chot);
    }

    public function test_quet_doi_soat_lan_thu_qua_han_phien_khi_mat_webhook_het_han(): void
    {
        $tt = $this->thanhToanMoi();
        $this->stripe->hetHan($tt->ma_phien_stripe);
        ThanhToan::query()->whereKey($tt->getKey())->update(['het_han_phien' => now()->subMinutes(5)]);

        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame('het_han', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame('khop', $tt->trang_thai_doi_soat);
    }

    public function test_khi_chot_thi_dong_phien_khac_con_mo_cua_don(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu, han: '+5 hours');
        $a = $this->thanhToanMoi($chu, $don);
        $phienA = $this->stripe->doiTuongWebhook($a->ma_phien_stripe);
        // BE ghi A hết hạn theo sự kiện cũ, khách mở lần B; sau đó tiền của A về hợp lệ trước khi B được trả.
        $this->guiWebhook($this->suKien('checkout.session.expired', ['status' => 'expired'] + $phienA))->assertOk();
        $b = $this->thanhToanMoi($chu, $don);

        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($a->ma_phien_stripe)))->assertOk();

        $this->assertTrue($a->refresh()->la_giao_dich_chot);
        $this->assertSame('expired', $this->stripe->phien[$b->ma_phien_stripe]['status'], 'Phiên B bị đóng để khách không trả lần hai');
        $this->assertSame('het_han', $b->refresh()->trang_thai_thanh_toan);
    }
}
