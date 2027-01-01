<?php

namespace Tests\Feature\ThanhToan;

use App\Models\ThanhToan;
use App\Models\User;
use App\Models\YeuCauHoanTien;
use App\Services\ThanhToan\HoanTienService;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;

/** BE-DQ-T3 (hoàn đồng thời) · BE-DQ-4 · A11-07, A11-08, H02-08, K09-08. */
class HoanTienTest extends ThanhToanTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->taoNguoiDung('admin');
    }

    private function daThu(): ThanhToan
    {
        $tt = $this->thanhToanMoi();
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();

        return $tt->refresh();
    }

    private function hoan(ThanhToan $tt, string $khoa)
    {
        return $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/refund", [
            'khoa_yeu_cau' => $khoa, 'ly_do' => 'Khách hủy sau khi trả',
        ]);
    }

    public function test_hoan_toan_phan_gui_stripe_mot_lan_va_cho_ket_qua_cuoi(): void
    {
        $tt = $this->daThu();

        $res = $this->hoan($tt, 'hoan-lan-1-0001')->assertStatus(202)->assertJsonPath('data.trang_thai_hoan', 'dang_xu_ly');
        $this->assertSame((int) $tt->so_tien, $res->json('data.so_tien'));
        $this->assertSame('da_thanh_toan', $tt->refresh()->trang_thai_thanh_toan, 'Chưa đổi khi Stripe còn pending');

        $maHoan = $res->json('data.ma_hoan_stripe');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded')))->assertOk();

        $this->assertSame('hoan_tien', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame('thanh_cong', YeuCauHoanTien::query()->where('ma_hoan_stripe', $maHoan)->value('trang_thai_hoan'));
        $this->assertSame(1, $this->soThongBao($tt->ma_don_hang, 'hoan_tien_thanh_cong'));
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_hai_yeu_cau_hoan_khac_khoa_chi_mot_hop_le(): void
    {
        $tt = $this->daThu();

        $this->hoan($tt, 'hoan-song-song-a')->assertStatus(202);
        $this->hoan($tt, 'hoan-song-song-b')->assertStatus(409)->assertJsonPath('code', 'DA_CO_YEU_CAU_HOAN');

        $this->assertSame(1, YeuCauHoanTien::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->count());
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_rang_buoc_db_chan_yeu_cau_hieu_luc_thu_hai_khi_bo_qua_kiem_tra_ung_dung(): void
    {
        $tt = $this->daThu();
        $dong = fn (string $khoa) => [
            'ma_thanh_toan' => $tt->ma_thanh_toan, 'khoa_yeu_cau' => $khoa, 'so_tien' => $tt->so_tien,
            'trang_thai_hoan' => 'cho_gui', 'ly_do' => 'thử ràng buộc',
        ];
        DB::table('yeu_cau_hoan_tien')->insert($dong('rang-buoc-a'));

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('yeu_cau_hoan_tien')->insert($dong('rang-buoc-b'));
    }

    public function test_gui_lai_cung_khoa_tra_yeu_cau_cu(): void
    {
        $tt = $this->daThu();

        $a = $this->hoan($tt, 'hoan-gui-lai-01');
        $b = $this->hoan($tt, 'hoan-gui-lai-01');

        $this->assertSame($a->json('data.ma_yeu_cau_hoan'), $b->json('data.ma_yeu_cau_hoan'));
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_mat_phan_hoi_khi_hoan_thi_doi_soat_khong_tao_khoan_thu_hai(): void
    {
        $tt = $this->daThu();
        $this->stripe->matPhanHoiLanToi = true;

        $this->hoan($tt, 'hoan-mat-mang-01')->assertStatus(202)->assertJsonPath('data.trang_thai_hoan', 'can_kiem_tra');
        $yc = YeuCauHoanTien::query()->where('khoa_yeu_cau', 'hoan-mat-mang-01')->firstOrFail();

        app(HoanTienService::class)->doiSoatYeuCau($yc);

        $yc->refresh();
        $this->assertSame('dang_xu_ly', $yc->trang_thai_hoan);
        $this->assertNotNull($yc->ma_hoan_stripe);
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    /** Quản trị bấm "Đối soát với Stripe" phải chốt được yêu cầu chưa rõ, kể cả khi yêu cầu chưa từng tới Stripe. */
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_doi_soat_giao_dich_xu_ly_yeu_cau_hoan_chua_ro(bool $daToiStripe): void
    {
        $tt = $this->daThu();
        $this->stripe->matPhanHoiLanToi = $daToiStripe;
        $this->stripe->loiLanToi = $daToiStripe ? null : 'ket_noi';
        $this->hoan($tt, 'hoan-chua-ro-01')->assertStatus(202)->assertJsonPath('data.trang_thai_hoan', 'can_kiem_tra');

        foreach ([1, 2] as $lan) {
            $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/reconcile")
                ->assertOk()->assertJsonPath('data.stripe.so_khoan_hoan', 1);
        }

        $yc = YeuCauHoanTien::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->sole();
        $this->assertSame('dang_xu_ly', $yc->trang_thai_hoan);
        $this->assertSame(array_key_first($this->stripe->hoan), $yc->ma_hoan_stripe);
        $this->assertCount(1, $this->stripe->hoan);
    }

    public function test_doi_soat_khi_stripe_van_mat_ket_noi_giu_yeu_cau_hoan_chua_ro(): void
    {
        $tt = $this->daThu();
        $this->stripe->loiLanToi = 'ket_noi';
        $this->hoan($tt, 'hoan-chua-ro-02')->assertStatus(202);

        $this->stripe->matPhanHoiLanToi = true;
        $this->actingAs($this->admin, 'sanctum')->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/reconcile")->assertOk();

        $this->assertSame('can_kiem_tra', YeuCauHoanTien::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->sole()->trang_thai_hoan);
        $this->assertSame('da_thanh_toan', $tt->refresh()->trang_thai_thanh_toan);
        $this->hoan($tt, 'hoan-chua-ro-03')->assertConflict()->assertJsonPath('code', 'DA_CO_YEU_CAU_HOAN');

        // Stripe trả lời lại: nhận đúng khoản đã tạo, không có khoản thứ hai.
        $this->postJson("/api/v1/admin/payments/{$tt->ma_thanh_toan}/reconcile")->assertOk();
        $this->assertSame('dang_xu_ly', YeuCauHoanTien::query()->where('ma_thanh_toan', $tt->ma_thanh_toan)->sole()->trang_thai_hoan);
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    /** Lần gửi đầu đã tạo khoản hoàn nhưng tiến trình dừng, lần gửi lại bị Stripe từ chối vì khóa. */
    #[TestWith([LoiYeuCauStripe::XAC_THUC])]
    #[TestWith([LoiYeuCauStripe::TRUNG_KHOA])]
    public function test_gui_lai_bi_tu_choi_van_giu_yeu_cau_cho_doi_soat(string $loai): void
    {
        $tt = $this->daThu();
        $this->stripe->matPhanHoiLanToi = true;
        $this->hoan($tt, 'hoan-tu-choi-lai')->assertStatus(202);
        $yc = YeuCauHoanTien::query()->where('khoa_yeu_cau', 'hoan-tu-choi-lai')->firstOrFail();
        $yc->forceFill(['trang_thai_hoan' => YeuCauHoanTien::CHO_GUI])->save();

        $this->stripe->loiLanToi = $loai;
        $this->hoan($tt, 'hoan-tu-choi-lai')->assertStatus(202)->assertJsonPath('data.trang_thai_hoan', 'can_kiem_tra');
        $this->hoan($tt, 'hoan-khoa-moi-02')->assertConflict()->assertJsonPath('code', 'DA_CO_YEU_CAU_HOAN');

        // Khôi phục khóa: đối soát nhận lại đúng khoản hoàn đã tạo ở lần đầu.
        $this->stripe->datTrangThaiHoan(array_key_first($this->stripe->hoan), 'succeeded');
        app(HoanTienService::class)->doiSoatYeuCau($yc->refresh());
        $this->assertSame('thanh_cong', $yc->refresh()->trang_thai_hoan);
        $this->assertSame('hoan_tien', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_khoa_stripe_sai_ngay_lan_gui_dau_la_hoan_that_bai_ro_rang(): void
    {
        $tt = $this->daThu();
        $this->stripe->loiLanToi = LoiYeuCauStripe::XAC_THUC;

        $this->hoan($tt, 'hoan-sai-khoa-01')->assertCreated()->assertJsonPath('data.trang_thai_hoan', 'that_bai');
        $this->hoan($tt, 'hoan-sai-khoa-02')->assertStatus(202);
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_su_kien_hoan_dao_thu_tu_van_ra_ket_qua_cuoi(): void
    {
        $tt = $this->daThu();
        $maHoan = $this->hoan($tt, 'hoan-dao-thu-tu')->json('data.ma_hoan_stripe');
        $pending = $this->stripe->hoan[$maHoan];
        $succeeded = $this->stripe->datTrangThaiHoan($maHoan, 'succeeded');

        $this->guiWebhook($this->suKien('refund.updated', $succeeded))->assertOk();
        $this->guiWebhook($this->suKien('refund.created', $pending))->assertOk();

        $this->assertSame('thanh_cong', YeuCauHoanTien::query()->where('ma_hoan_stripe', $maHoan)->value('trang_thai_hoan'));
        $this->assertSame('hoan_tien', $tt->refresh()->trang_thai_thanh_toan);
    }

    public function test_hoan_that_bai_sau_thanh_cong_tra_ve_da_thu_va_canh_bao(): void
    {
        $tt = $this->daThu();
        $maHoan = $this->hoan($tt, 'hoan-that-bai-01')->json('data.ma_hoan_stripe');
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($maHoan, 'succeeded')))->assertOk();
        $this->guiWebhook($this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maHoan, 'failed', 'expired_or_canceled_card')))->assertOk();

        $this->assertSame('da_thanh_toan', $tt->refresh()->trang_thai_thanh_toan);
        $this->assertDatabaseHas('canh_bao_doi_soat', ['ma_thanh_toan' => $tt->ma_thanh_toan, 'loai_canh_bao' => 'hoan_that_bai']);

        // Yêu cầu thất bại giải phóng chỗ: được tạo yêu cầu mới.
        $this->hoan($tt, 'hoan-that-bai-02')->assertStatus(202);
    }

    public function test_khong_hoan_giao_dich_chua_thu(): void
    {
        $tt = $this->thanhToanMoi();

        $this->hoan($tt, 'hoan-chua-thu-01')->assertStatus(409)->assertJsonPath('code', 'SAI_TRANG_THAI');
        $this->assertSame(0, $this->stripe->soLanTaoHoanThat);
    }

    public function test_hoan_tren_dashboard_duoc_ghi_lai_kem_canh_bao(): void
    {
        $tt = $this->daThu();
        $hoan = ['id' => 're_dashboard_1', 'object' => 'refund', 'amount' => $tt->so_tien, 'currency' => 'vnd',
            'payment_intent' => $tt->ma_payment_intent_stripe, 'metadata' => [], 'status' => 'succeeded'];

        $this->guiWebhook($this->suKien('refund.created', $hoan))->assertOk();

        $this->assertDatabaseHas('yeu_cau_hoan_tien', ['ma_hoan_stripe' => 're_dashboard_1', 'nguon_yeu_cau' => 'stripe', 'trang_thai_hoan' => 'thanh_cong']);
        $this->assertDatabaseHas('canh_bao_doi_soat', ['loai_canh_bao' => 'hoan_ngoai_he_thong', 'ma_thanh_toan' => $tt->ma_thanh_toan]);
        $this->assertSame('hoan_tien', $tt->refresh()->trang_thai_thanh_toan);
    }

    public function test_ch_de_nghi_hoan_qua_hop_dong_noi_bo(): void
    {
        $tt = $this->daThu();

        [$http, $yc] = app(HoanTienService::class)->deNghiHoan($tt->ma_thanh_toan, 'huy-don-'.$tt->ma_don_hang, 'Hủy đơn hợp lệ', 'huy_don');

        $this->assertSame(201, $http);
        $this->assertSame('huy_don', $yc->nguon_yeu_cau);
        $this->assertSame('dang_xu_ly', $yc->trang_thai_hoan);
    }
}
