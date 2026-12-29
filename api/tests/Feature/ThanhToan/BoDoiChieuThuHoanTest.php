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
        $homNay = now()->toDateString();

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
            ->whereIn('loai_su_kien', ['da_thu', 'hoan_tien_thanh_cong'])->orderBy('ma_su_kien')->pluck('loai_su_kien')->all();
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
}
