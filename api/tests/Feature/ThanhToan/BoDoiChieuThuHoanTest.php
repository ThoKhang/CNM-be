<?php

namespace Tests\Feature\ThanhToan;

use App\Models\DonHang;
use App\Models\ThanhToan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CartDatabaseTestCase;
use Tests\Support\DungDuLieuThanhToan;

/**
 * Hai bộ đối chiếu bàn giao cho NH và NC (BE-DQ-1…6 · K09, A11, H02, H03-07), đi từ giỏ hàng qua API thật.
 * So thanh_toan, su_kien_webhook_stripe, đơn, sổ kho, sự kiện thư và báo cáo kỳ trước và sau khi phát lại.
 */
class BoDoiChieuThuHoanTest extends CartDatabaseTestCase
{
    use DatabaseTransactions;
    use DungDuLieuThanhToan;

    private User $khach;

    private User $admin;

    private string $bienThe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpThanhToan();
        $this->khach = $this->taoNguoiDung();
        $this->admin = $this->taoNguoiDung('admin');
        $this->bienThe = $this->sku($this->category(), stock: 4)['ma_bien_the'];
    }

    private function datTuGio(): DonHang
    {
        Sanctum::actingAs($this->khach, ['cart', 'orders']);
        $dong = $this->postJson(self::CART.'/items', ['ma_bien_the' => $this->bienThe, 'so_luong' => 1])
            ->assertCreated()->json('data.dong.0');
        $this->patchJson(self::CART.'/items/'.$dong['ma_chi_tiet_gio_hang'].'/selection', [
            'da_chon' => true, 'gia_da_xem' => $dong['gia_ban'],
        ])->assertOk();
        $nhap = [
            'nguon' => 'gio_hang',
            'ma_dia_chi' => $this->shippingAddress($this->khach),
            'dong' => [['ma_chi_tiet_gio_hang' => $dong['ma_chi_tiet_gio_hang'], 'so_luong' => 1]],
        ];
        $nhap['ma_bao_gia'] = $this->postJson('/api/v1/checkout/quote', $nhap)->assertOk()->json('data.ma_bao_gia');
        $don = $this->postJson('/api/v1/orders', $nhap, ['Idempotency-Key' => (string) Str::uuid()])->assertCreated()->json('data');

        return DonHang::query()->findOrFail($don['ma_don_hang']);
    }

    private function quanTri(string $phuongThuc, string $duongDan, array $dl = [])
    {
        return $this->actingAs($this->admin, 'sanctum')->json($phuongThuc, '/api/v1/admin/'.$duongDan, $dl);
    }

    /** @return array<string, mixed> Mọi con số không được đổi khi phát lại. */
    private function anhDoiChieu(DonHang $don): array
    {
        $maDon = $don->getKey();
        $homNay = now('Asia/Ho_Chi_Minh')->toDateString();

        return [
            'don' => $don->refresh()->trang_thai_don_hang,
            'thanh_toan' => DB::table('thanh_toan')->where('ma_don_hang', $maDon)->orderBy('ma_thanh_toan')
                ->get(['ma_thanh_toan', 'trang_thai_thanh_toan', 'la_giao_dich_chot', 'trang_thai_doi_soat', 'so_tien'])->toJson(),
            'hoan' => DB::table('yeu_cau_hoan_tien')->join('thanh_toan', 'thanh_toan.ma_thanh_toan', '=', 'yeu_cau_hoan_tien.ma_thanh_toan')
                ->where('ma_don_hang', $maDon)->get(['ma_hoan_stripe', 'trang_thai_hoan', 'yeu_cau_hoan_tien.so_tien'])->toJson(),
            'ton' => (int) DB::table('bien_the_san_pham')->where('ma_bien_the', $this->bienThe)->value('so_luong_ton'),
            'so_kho' => DB::table('lich_su_ton_kho')->where('ma_don_hang', $maDon)->count(),
            'lich_su_don' => DB::table('lich_su_trang_thai_don_hang')->where('ma_don_hang', $maDon)->count(),
            'thong_bao' => $this->soThongBao($maDon),
            'thu_thanh_toan' => $this->thuThanhToan(),
            'bao_cao' => $this->quanTri('GET', "payments/summary?tu_ngay={$homNay}&den_ngay={$homNay}")->assertOk()->json('data.tong'),
        ];
    }

    /** @return list<string> */
    private function thuThanhToan(): array
    {
        return DB::table('su_kien_gui_mail')->where('ma_nguoi_nhan', $this->khach->getKey())
            ->whereIn('loai_su_kien', ['da_thu', 'hoan_tien_thanh_cong', 'hoan_tien_that_bai'])
            ->orderBy('du_lieu_an_toan->ma_thong_bao')->pluck('loai_su_kien')->all();
    }

    public function test_bo_thu_hai_tab_mot_phien_va_phat_lai_khong_doi_so_lieu(): void
    {
        $don = $this->datTuGio();
        $this->assertSame(3, $this->anhDoiChieu($don)['ton']);

        // Hai tab, hai khóa: cùng lần thu, cùng phiên, tiền do BE xác định.
        $tab1 = $this->moPhien($this->khach, $don)->assertCreated();
        $tab2 = $this->moPhien($this->khach, $don)->assertOk();
        $this->assertSame($tab1->json('data.url'), $tab2->json('data.url'));
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
        $payments = '/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/payments';
        $this->getJson($payments)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_thanh_toan', $tab1->json('data.ma_thanh_toan'))
            ->assertJsonPath('data.0.so_tien', (int) $don->tong_tien);

        // Khách quay về trước webhook: chưa được coi là đã thu.
        $tt = ThanhToan::query()->findOrFail($tab1->json('data.ma_thanh_toan'));
        $phien = $this->stripe->traTien($tt->ma_phien_stripe);
        $this->getJson($payments)->assertJsonPath('data.0.trang_thai_thanh_toan', 'chua_thanh_toan')
            ->assertJsonPath('don_hang.trang_thai_don_hang', DonHang::CHO_THANH_TOAN);

        $suKien = $this->suKien('checkout.session.completed', $phien, 'evt_bo_thu');
        $this->guiWebhook($suKien)->assertOk();
        $truoc = $this->anhDoiChieu($don);
        $this->assertSame(DonHang::CHO_XAC_NHAN, $truoc['don']);
        $this->assertSame(['da_thu'], $truoc['thu_thanh_toan']);
        $this->assertSame([3, 1, 1], [$truoc['ton'], $truoc['so_kho'], $truoc['thong_bao']]);

        $this->guiWebhook($suKien)->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.async_payment_succeeded', $phien))->assertOk();
        $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/reconcile")->assertOk()->assertJsonPath('data.sau.trang_thai_doi_soat', 'khop');
        $this->quanTri('POST', 'webhooks/'.$this->suKienTheoMa('evt_bo_thu')->ma_su_kien.'/retry')->assertConflict()->assertJsonPath('code', 'DA_XU_LY');
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame($truoc, $this->anhDoiChieu($don));
        $this->assertSame(1, $this->suKienTheoMa('evt_bo_thu')->so_lan_xu_ly);
    }

    public function test_bo_hoan_tien_den_sau_khi_het_han_khong_giu_kho_lai_va_chi_hoan_mot_lan(): void
    {
        $don = $this->datTuGio();
        $tt = $this->thanhToanMoi($this->khach, $don);
        $don->forceFill(['ngay_dat' => now()->subHours(2), 'han_thanh_toan' => now()->subHour()])->save();
        $this->artisan('don-hang:het-han')->assertSuccessful();
        $dau = $this->anhDoiChieu($don);
        $this->assertSame([DonHang::DA_HUY, 4, 2], [$dau['don'], $dau['ton'], $dau['so_kho']]);

        // Webhook mất: quản trị đối soát phát hiện tiền đã về cho đơn hủy.
        $this->stripe->traTien($tt->ma_phien_stripe);
        $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/reconcile")->assertOk()
            ->assertJsonPath('data.ket_qua', 'tien_den_muon')
            ->assertJsonPath('data.sau.trang_thai_doi_soat', 'lech')
            ->assertJsonPath('data.sau.la_giao_dich_chot', false);
        $giua = $this->anhDoiChieu($don);
        $this->assertSame([DonHang::DA_HUY, 4, 2, []], [$giua['don'], $giua['ton'], $giua['so_kho'], $giua['thu_thanh_toan']]);

        $hoan = fn (string $khoa) => $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/refund", ['khoa_yeu_cau' => $khoa, 'ly_do' => 'Tiền đến muộn']);
        $lan1 = $hoan('hoan-bo-doi-chieu')->assertStatus(202)
            ->assertJsonPath('data.so_tien', (int) $don->tong_tien)
            ->assertJsonPath('data.ma_nguoi_yeu_cau', (string) $this->admin->getKey());
        $this->assertSame($lan1->json('data.ma_hoan_stripe'), $hoan('hoan-bo-doi-chieu')->assertStatus(202)->json('data.ma_hoan_stripe'));
        $hoan('hoan-khoa-khac')->assertConflict()->assertJsonPath('code', 'DA_CO_YEU_CAU_HOAN');

        // Sự kiện hoàn lỗi giữa chừng rồi được quản trị xử lý lại.
        $suKien = $this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($lan1->json('data.ma_hoan_stripe'), 'succeeded'), 'evt_bo_hoan');
        $loi = true;
        DB::connection()->beforeExecuting(function (string $sql) use (&$loi): void {
            if ($loi && str_starts_with($sql, 'update `yeu_cau_hoan_tien`')) {
                $loi = false;
                throw new \RuntimeException('Lỗi DB giả lập khi ghi kết quả hoàn.');
            }
        });
        $this->guiWebhook($suKien)->assertOk();
        $this->assertSame('that_bai', $this->suKienTheoMa('evt_bo_hoan')->trang_thai_xu_ly);
        $this->quanTri('POST', 'webhooks/'.$this->suKienTheoMa('evt_bo_hoan')->ma_su_kien.'/retry')->assertOk()
            ->assertJsonPath('data.trang_thai_xu_ly', 'da_xu_ly')
            ->assertJsonPath('data.so_lan_xu_ly', 2)
            ->assertJsonPath('data.so_lan_yeu_cau_xu_ly_lai', 1)
            ->assertJsonPath('data.ma_nguoi_yeu_cau_xu_ly_lai', (string) $this->admin->getKey());

        $truoc = $this->anhDoiChieu($don);
        $this->assertSame(['hoan_tien_thanh_cong'], $truoc['thu_thanh_toan']);
        $this->assertSame([DonHang::DA_HUY, 4, 2], [$truoc['don'], $truoc['ton'], $truoc['so_kho']]);
        $this->assertSame($giua['bao_cao']['tong_hoan'] + (int) $don->tong_tien, $truoc['bao_cao']['tong_hoan']);
        $this->assertSame($giua['bao_cao']['so_lan_hoan'] + 1, $truoc['bao_cao']['so_lan_hoan']);

        $this->guiWebhook($suKien)->assertOk();
        $this->guiWebhook($this->suKien('refund.updated', $this->stripe->hoan[$lan1->json('data.ma_hoan_stripe')]))->assertOk();
        $hoan('hoan-khoa-khac')->assertConflict();
        $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/reconcile")->assertOk()->assertJsonPath('data.sau.trang_thai_doi_soat', 'khop');
        $this->artisan('thanh-toan:quet')->assertSuccessful();

        $this->assertSame($truoc, $this->anhDoiChieu($don));
        $this->assertSame(1, $this->stripe->soLanTaoHoanThat);
    }

    public function test_huy_khi_stripe_chua_ro_giu_kho_va_van_ghi_nhan_khoan_thu_den_sau(): void
    {
        $don = $this->datTuGio();
        $tt = $this->thanhToanMoi($this->khach, $don);
        Sanctum::actingAs($this->khach, ['orders']);
        $huy = fn () => $this->postJson('/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/cancel', ['ly_do_huy' => 'Đổi ý']);

        $this->stripe->loiLanToi = 'ket_noi';
        $huy()->assertConflict()->assertJsonPath('code', 'THANH_TOAN_CHUA_RO');
        $giua = $this->anhDoiChieu($don);
        $this->assertSame([DonHang::CHO_THANH_TOAN, 3, 1], [$giua['don'], $giua['ton'], $giua['so_kho']]);

        // Khách trả xong trên phiên còn mở: thu được chốt, kho không trả rồi giữ lại.
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();
        $sau = $this->anhDoiChieu($don);
        $this->assertSame([DonHang::CHO_XAC_NHAN, 3, 1, ['da_thu']], [$sau['don'], $sau['ton'], $sau['so_kho'], $sau['thu_thanh_toan']]);
        $this->assertTrue((bool) $tt->refresh()->la_giao_dich_chot);
    }

    public function test_thu_va_hoan_khac_ngay_khop_dashboard_o_tung_ky_va_ca_hai_ky(): void
    {
        $tien = 6430000;
        $ngayThu = now('Asia/Ho_Chi_Minh')->addDays(10)->setTime(23, 59, 50);
        $ngayHoan = $ngayThu->copy()->addSeconds(20); // 00:00:10 hôm sau theo giờ Việt Nam, cùng ngày UTC.
        [$ky1, $ky2] = [$ngayThu->toDateString(), $ngayHoan->toDateString()];

        $don = $this->taoDon($this->khach, $tien, '+12 days');
        $this->travelTo($ngayThu->copy()->utc());
        $tt = $this->thanhToanMoi($this->khach, $don);
        $thu = $this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe));
        $this->guiWebhook($thu)->assertOk();

        $this->travelTo($ngayHoan->copy()->utc());
        $hoan = $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/refund", ['khoa_yeu_cau' => 'hoan-khac-ky-01', 'ly_do' => 'Khách trả hàng'])->assertStatus(202);
        $tong = fn (string $tu, string $den) => collect($this->quanTri('GET', "dashboard?tu_ngay={$tu}&den_ngay={$den}")->assertOk()->json('data.tong'))
            ->only(['tong_thu', 'tong_hoan', 'thuc_thu'])->all();
        // Đang chờ Stripe: chưa trừ doanh thu, chưa gửi thư hoàn.
        $this->assertSame(['tong_thu' => $tien, 'tong_hoan' => 0, 'thuc_thu' => $tien], $tong($ky1, $ky2));
        $this->assertSame(['da_thu'], $this->thuThanhToan());

        $daHoan = $this->stripe->datTrangThaiHoan($hoan->json('data.ma_hoan_stripe'), 'succeeded');
        $this->guiWebhook($this->suKien('refund.updated', $daHoan))->assertOk();
        $doiChieu = function () use ($tong, $ky1, $ky2, $tien): void {
            $this->assertSame(['tong_thu' => $tien, 'tong_hoan' => 0, 'thuc_thu' => $tien], $tong($ky1, $ky1));
            $this->assertSame(['tong_thu' => 0, 'tong_hoan' => $tien, 'thuc_thu' => -$tien], $tong($ky2, $ky2));
            $this->assertSame(['tong_thu' => $tien, 'tong_hoan' => $tien, 'thuc_thu' => 0], $tong($ky1, $ky2));
            $this->assertSame(['da_thu', 'hoan_tien_thanh_cong'], $this->thuThanhToan());
        };
        $doiChieu();

        // Sự kiện thu và hoàn đến lại sau cùng: trạng thái đã hoàn không lùi về đã thu.
        $this->guiWebhook($thu)->assertOk();
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->doiTuongWebhook($tt->ma_phien_stripe)))->assertOk();
        $this->guiWebhook($this->suKien('refund.updated', $daHoan))->assertOk();
        $this->assertSame(ThanhToan::HOAN_TIEN, $tt->refresh()->trang_thai_thanh_toan);
        $doiChieu();
    }

    public function test_hoan_bi_dao_tra_lai_doanh_thu_va_hoan_lai_chi_tinh_mot_lan(): void
    {
        $tien = 6430000;
        $luc = fn (int $ngay) => now('Asia/Ho_Chi_Minh')->startOfDay()->addDays($ngay)->setTime(10, 0);
        $moc = [$luc(10), $luc(11), $luc(12)]; // Ngày thu, ngày hoàn rồi bị đảo, ngày hoàn lại.
        $ky = array_map(fn ($m) => $m->toDateString(), $moc);
        $tong = fn (int $tu, int $den) => array_values(collect($this->quanTri('GET', "dashboard?tu_ngay={$ky[$tu]}&den_ngay={$ky[$den]}")
            ->assertOk()->json('data.tong'))->only(['tong_thu', 'tong_hoan', 'thuc_thu'])->all());

        $don = $this->taoDon($this->khach, $tien, '+14 days');
        $this->travelTo($moc[0]->copy()->utc());
        $tt = $this->thanhToanMoi($this->khach, $don);
        $this->guiWebhook($this->suKien('checkout.session.completed', $this->stripe->traTien($tt->ma_phien_stripe)))->assertOk();
        $soKho = DB::table('lich_su_ton_kho')->where('ma_don_hang', $don->getKey())->count();
        $hoan = function (string $khoa, string $trangThai) use ($tt): array {
            $ma = $this->quanTri('POST', "payments/{$tt->ma_thanh_toan}/refund", ['khoa_yeu_cau' => $khoa, 'ly_do' => 'Khách trả hàng'])
                ->assertStatus(202)->json('data.ma_hoan_stripe');
            $suKien = $this->suKien('refund.updated', $this->stripe->datTrangThaiHoan($ma, $trangThai));
            $this->guiWebhook($suKien)->assertOk();

            return [$ma, $suKien];
        };

        $this->travelTo($moc[1]->copy()->utc());
        [$maDau, $thanhCong] = $hoan('hoan-bi-dao-ky-1', 'succeeded');
        $this->assertSame([0, $tien, -$tien], $tong(1, 1));

        $this->guiWebhook($this->suKien('refund.failed', $this->stripe->datTrangThaiHoan($maDau, 'failed', 'expired_or_canceled_card')))->assertOk();
        $this->guiWebhook($thanhCong)->assertOk();
        $this->guiWebhook($this->suKien('refund.updated', $thanhCong['data']['object']))->assertOk(); // Bản succeeded cũ đến sau.
        $this->assertSame([0, 0, 0], $tong(1, 1));
        $this->assertSame([$tien, 0, $tien], $tong(0, 2));
        $this->assertSame(ThanhToan::DA_THANH_TOAN, $tt->refresh()->trang_thai_thanh_toan);
        $this->quanTri('GET', 'payments?bat_thuong=1&q='.$tt->ma_phien_stripe)->assertOk()->assertJsonCount(1, 'data');

        $this->travelTo($moc[2]->copy()->utc());
        $hoan('hoan-bi-dao-ky-2', 'succeeded');
        $this->assertSame([[$tien, 0, $tien], [0, 0, 0], [0, $tien, -$tien], [$tien, $tien, 0]], [$tong(0, 0), $tong(1, 1), $tong(2, 2), $tong(0, 2)]);
        $this->quanTri('GET', 'payments?bat_thuong=1&q='.$tt->ma_phien_stripe)->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame($soKho, DB::table('lich_su_ton_kho')->where('ma_don_hang', $don->getKey())->count());
        $this->assertSame(['da_thu', 'hoan_tien_thanh_cong', 'hoan_tien_that_bai', 'hoan_tien_thanh_cong'], $this->thuThanhToan());
    }
}
