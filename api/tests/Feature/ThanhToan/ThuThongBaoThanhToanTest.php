<?php

namespace Tests\Feature\ThanhToan;

use App\Contracts\MailEventSender;
use App\Contracts\MailSendResult;
use App\Events\ThongBaoThanhToanDaGhi;
use App\Jobs\SendMailEvent;
use App\Listeners\DangKyThuThanhToan;
use App\Mail\EventNotification;
use App\Models\MailEvent;
use App\Models\ThanhToan;
use App\Models\ThongBaoThanhToan;
use App\Models\User;
use App\Services\MailEventDispatcher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/**
 * BE-DQ-3, 4, 6 · H01-03, H01-08: thông báo thu và hoàn tiền vào hàng đợi thư đúng một lần.
 * Chỉ gửi sau khi backend chốt kết quả. Lỗi gửi thư không tạo giao dịch hay lần hoàn mới.
 */
class ThuThongBaoThanhToanTest extends ThanhToanTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->taoNguoiDung('admin');
    }

    private function thongBao(int $maDonHang, string $loai): ThongBaoThanhToan
    {
        return ThongBaoThanhToan::query()->where('ma_don_hang', $maDonHang)->where('loai_thong_bao', $loai)->sole();
    }

    private function suKienThu(int $maDonHang, ?string $loai = null)
    {
        return MailEvent::query()->whereJsonContains('du_lieu_an_toan->ma_don_hang', $maDonHang)
            ->when($loai, fn ($q) => $q->where('loai_su_kien', $loai));
    }

    private function hoan(ThanhToan $tt, string $khoa)
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/refund", [
            'khoa_yeu_cau' => $khoa, 'ly_do' => 'Khách hủy sau khi trả',
        ]);
    }

    /** Trả tiền bằng webhook và trả về lần thu đã chốt. */
    private function daThu(?User $chu = null): ThanhToan
    {
        $tt = $this->thanhToanMoi($chu);
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();

        return $tt->refresh();
    }

    public function test_listener_duoc_dang_ky_dung_mot_lan(): void
    {
        $this->assertSame(1, collect(Event::getRawListeners()[ThongBaoThanhToanDaGhi::class] ?? [])
            ->filter(fn ($l) => str_starts_with((string) (is_array($l) ? $l[0] : $l), DangKyThuThanhToan::class))->count());
    }

    public function test_da_thu_dang_ky_mot_thu_cho_chu_don_du_phat_lai_va_quet(): void
    {
        $chu = $this->taoNguoiDung();
        $tt = $this->thanhToanMoi($chu);
        $suKien = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe), 'evt_thu_mail_1');

        $this->guiWebhook($suKien)->assertOk();
        $this->guiWebhook($suKien)->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.async_payment_succeeded', $this->stripe->doiTuongWebhook($tt->ma_phien_stripe)))->assertOk();

        $tb = $this->thongBao($tt->ma_don_hang, ThongBaoThanhToan::DA_THU);
        // Lệnh quét phát lại cùng thông báo (khi chưa kịp ghi da_phat) và gọi tay thêm lần nữa.
        ThongBaoThanhToan::query()->whereKey($tb->getKey())->update(['trang_thai_phat' => 'cho_phat', 'ngay_tao' => now()->subMinutes(3)]);
        $this->artisan('thanh-toan:quet')->assertSuccessful();
        ThongBaoThanhToan::phat(ThongBaoThanhToan::DA_THU, (int) $tb->ma_tham_chieu);

        $tt->refresh();
        $mail = MailEvent::query()->findOrFail(DangKyThuThanhToan::maSuKien('da_thu', (int) $tb->ma_thong_bao));
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang));
        $this->assertSame(1, $this->suKienThu($tt->ma_don_hang)->count());
        $this->assertSame('da_thu', $mail->loai_su_kien);
        $this->assertSame($chu->getKey(), $mail->ma_nguoi_nhan);
        $this->assertSame(MailEvent::CHO_XU_LY, $mail->trang_thai);
        $this->assertEquals([
            'ma_thong_bao' => (int) $tb->ma_thong_bao, 'ma_don_hang' => (int) $tt->ma_don_hang,
            'ma_thanh_toan' => (int) $tt->ma_thanh_toan, 'so_tien' => (int) $tt->so_tien, 'don_vi_tien_te' => 'VND',
        ], $mail->du_lieu_an_toan);
        $this->assertSame(6430000, $mail->du_lieu_an_toan['so_tien']);
        Queue::assertPushed(SendMailEvent::class, 1);
        $this->assertSame('da_phat', $tb->refresh()->trang_thai_phat);
    }

    public function test_quay_ve_tu_stripe_hoac_chua_thu_thi_khong_gui_thu(): void
    {
        $tt = $this->thanhToanMoi();
        // Phiên hoàn tất nhưng tiền chưa về (thanh toán bất đồng bộ) và khách đã thấy trang quay về.
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->hoanTatChuaThu($tt->ma_phien_stripe)))->assertOk();

        $this->assertNotSame(ThanhToan::DA_THANH_TOAN, $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame(0, $this->suKienThu($tt->ma_don_hang)->count());
        Queue::assertNotPushed(SendMailEvent::class);
    }

    public function test_hoan_thanh_cong_dang_ky_mot_thu_doc_chu_don_tu_ma_don_hang(): void
    {
        $chu = $this->taoNguoiDung();
        $tt = $this->daThu($chu);
        $res = $this->hoan($tt, 'hoan-thu-mail-01')->assertStatus(202);
        $maHoan = $res->json('data.ma_hoan_stripe');

        // Đề nghị hoàn đang chờ Stripe chưa đủ căn cứ để báo hoàn thành công.
        $this->assertSame(0, $this->suKienThu($tt->ma_don_hang, 'hoan_tien_thanh_cong')->count());

        $thanhCong = $this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded'), 'evt_hoan_mail_1');
        $this->guiWebhook($thanhCong)->assertOk();
        $this->guiWebhook($thanhCong)->assertOk();
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->hoan[$maHoan]))->assertOk();

        $tb = $this->thongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THANH_CONG);
        $this->assertArrayNotHasKey('ma_nguoi_dung', $tb->du_lieu);
        ThongBaoThanhToan::phat(ThongBaoThanhToan::HOAN_THANH_CONG, (int) $tb->ma_tham_chieu);

        $mail = MailEvent::query()->findOrFail('hoan_tien_thanh_cong:'.$tb->ma_thong_bao);
        $this->assertSame(1, $this->suKienThu($tt->ma_don_hang, 'hoan_tien_thanh_cong')->count());
        $this->assertSame($chu->getKey(), $mail->ma_nguoi_nhan);
        $this->assertSame((int) $tb->ma_tham_chieu, $mail->du_lieu_an_toan['ma_yeu_cau_hoan']);
        $this->assertIsInt($mail->du_lieu_an_toan['ma_yeu_cau_hoan']);
        $this->assertSame((int) $tt->so_tien, $mail->du_lieu_an_toan['so_tien']);
        $this->assertSame('VND', $mail->du_lieu_an_toan['don_vi_tien_te']);
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
        // Một thư thu và một thư hoàn.
        Queue::assertPushed(SendMailEvent::class, 2);
    }

    public function test_hoan_that_bai_hoac_chua_ro_khong_gui_thu_hoan_thanh_cong(): void
    {
        $tt = $this->daThu();
        $maHoan = $this->hoan($tt, 'hoan-that-bai-mail')->json('data.ma_hoan_stripe');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'requires_action')))->assertOk();
        $this->guiWebhook($this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maHoan, 'failed', 'expired_or_canceled_card')))->assertOk();

        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THAT_BAI));
        $this->assertSame(0, $this->soThongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THANH_CONG));
        $this->assertSame(0, $this->suKienThu($tt->ma_don_hang, 'hoan_tien_thanh_cong')->count());
        $this->assertSame(0, $this->suKienThu($tt->ma_don_hang, 'hoan_tien_that_bai')->count());
        $this->assertSame(1, $this->suKienThu($tt->ma_don_hang)->count(), 'Chỉ còn thư đã thu');
    }

    public function test_hoan_bi_dao_sau_khi_da_bao_thanh_cong_thi_gui_mot_thu_dinh_chinh(): void
    {
        $chu = $this->taoNguoiDung();
        $tt = $this->daThu($chu);
        $maHoan = $this->hoan($tt, 'hoan-bi-dao-01')->json('data.ma_hoan_stripe');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded')))->assertOk();
        $thatBai = $this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maHoan, 'failed', 'expired_or_canceled_card'));
        $this->guiWebhook($thatBai)->assertOk();
        $this->guiWebhook($thatBai)->assertOk();
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->hoan[$maHoan]))->assertOk();

        $tb = $this->thongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THAT_BAI);
        ThongBaoThanhToan::phat(ThongBaoThanhToan::HOAN_THAT_BAI, (int) $tb->ma_tham_chieu);

        $mail = $this->suKienThu($tt->ma_don_hang, 'hoan_tien_that_bai')->sole();
        $this->assertSame('hoan_tien_that_bai:'.$tb->ma_thong_bao, $mail->ma_su_kien);
        $this->assertSame($chu->getKey(), $mail->ma_nguoi_nhan);
        $this->assertSame((int) $tb->ma_tham_chieu, $mail->du_lieu_an_toan['ma_yeu_cau_hoan']);
        $this->assertSame((int) $tt->so_tien, $mail->du_lieu_an_toan['so_tien']);
        Queue::assertPushed(SendMailEvent::class, 3);

        $thu = new EventNotification($mail->loai_su_kien, $mail->du_lieu_an_toan);
        $thu->assertHasSubject('[VELO7] Hoàn tiền chưa thành công');
        $thu->assertSeeInText('chưa về phương thức thanh toán của bạn');
        $thu->assertSeeInText('#'.$tb->ma_tham_chieu);
    }

    public function test_khong_phat_muon_thu_hoan_thanh_cong_khi_khoan_hoan_da_that_bai(): void
    {
        $tt = $this->daThu();
        $maHoan = $this->hoan($tt, 'hoan-phat-muon-01')->json('data.ma_hoan_stripe');
        // Hàng đợi thư lỗi đúng lúc hoàn thành công, thông báo chờ lệnh quét.
        $loi = true;
        MailEvent::creating(function () use (&$loi): void {
            if ($loi) {
                $loi = false;
                throw new RuntimeException('Hàng đợi thư không phản hồi');
            }
        });
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded')))->assertOk();
        $tb = $this->thongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THANH_CONG);
        $this->assertSame('cho_phat', $tb->trang_thai_phat);
        $this->guiWebhook($this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maHoan, 'failed')))->assertOk();

        ThongBaoThanhToan::query()->whereKey($tb->getKey())->update(['ngay_tao' => now()->subMinutes(3)]);
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        // Khách chưa từng được báo hoàn thành công: không có gì để đính chính.
        $this->assertSame('da_phat', $tb->refresh()->trang_thai_phat);
        $this->assertSame(['da_thu'], $this->suKienThu($tt->ma_don_hang)->pluck('loai_su_kien')->all());
        MailEvent::flushEventListeners();
    }

    public function test_loi_dang_ky_thu_khong_hong_webhook_va_quet_phat_lai_mot_lan(): void
    {
        // Lần ghi su_kien_gui_mail đầu tiên lỗi như mất kết nối DB, các lần sau bình thường.
        $soLanLoi = 0;
        MailEvent::creating(function () use (&$soLanLoi): void {
            if ($soLanLoi++ === 0) {
                throw new RuntimeException('Hàng đợi thư không phản hồi');
            }
        });

        $tt = $this->daThu();
        $tb = $this->thongBao($tt->ma_don_hang, ThongBaoThanhToan::DA_THU);
        $this->assertSame(ThanhToan::DA_THANH_TOAN, $tt->trang_thai_thanh_toan, 'Nghiệp vụ đã commit');
        $this->assertSame('cho_phat', $tb->trang_thai_phat);
        $this->assertSame(0, $this->suKienThu($tt->ma_don_hang)->count());

        ThongBaoThanhToan::query()->whereKey($tb->getKey())->update(['ngay_tao' => now()->subMinutes(3)]);
        $this->artisan('thanh-toan:quet')->assertSuccessful();
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame('da_phat', $tb->refresh()->trang_thai_phat);
        $this->assertSame(1, $this->suKienThu($tt->ma_don_hang)->count());
        $this->assertSame(1, $soLanLoi - 1, 'Quét chỉ đăng ký lại đúng một lần');
        Queue::assertPushed(SendMailEvent::class, 1);
        MailEvent::flushEventListeners();
    }

    public function test_gui_thu_loi_khong_tao_giao_dich_moi_va_khong_hoan_lai(): void
    {
        $tt = $this->daThu();
        $maHoan = $this->hoan($tt, 'hoan-gui-loi-01')->json('data.ma_hoan_stripe');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded')))->assertOk();

        $soPhien = $this->stripe->soLanTaoPhienThat;
        $soHoan = $this->stripe->soLanTaoHoanThat;
        $soLanThu = ThanhToan::query()->where('ma_don_hang', $tt->ma_don_hang)->count();

        $sender = $this->mock(MailEventSender::class);
        $sender->shouldReceive('guiMotLan')->andReturn(
            MailSendResult::TemporaryFailure, MailSendResult::Unknown, MailSendResult::PermanentFailure,
        );
        $dispatcher = app(MailEventDispatcher::class);
        foreach (Queue::pushed(SendMailEvent::class) as $job) {
            $job->handle($dispatcher, $sender);
            $job->handle($dispatcher, $sender);
        }
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame($soPhien, $this->stripe->soLanTaoPhienThat);
        $this->assertSame($soHoan, $this->stripe->soLanTaoHoanThat);
        $this->assertSame(1, $soHoan);
        $this->assertSame($soLanThu, ThanhToan::query()->where('ma_don_hang', $tt->ma_don_hang)->count());
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang, ThongBaoThanhToan::DA_THU));
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang, ThongBaoThanhToan::HOAN_THANH_CONG));
        $this->assertSame(ThanhToan::HOAN_TIEN, $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame(2, $this->suKienThu($tt->ma_don_hang)->count());
        $this->assertNotContains(MailEvent::THANH_CONG, $this->suKienThu($tt->ma_don_hang)->pluck('trang_thai')->all());
    }
}
