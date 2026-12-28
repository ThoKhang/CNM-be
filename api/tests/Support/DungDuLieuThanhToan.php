<?php

namespace Tests\Support;

use App\Jobs\SendMailEvent;
use App\Models\DonHang;
use App\Models\SuKienWebhookStripe;
use App\Models\ThanhToan;
use App\Models\User;
use App\Services\ThanhToan\Stripe\CongStripe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Dữ liệu mẫu cho test thanh toán trên MySQL thật (shop_xe_dap_test đã nạp 01-shop.sql và migration).
 * Mỗi test chạy trong transaction riêng (DatabaseTransactions) nên không để lại dữ liệu.
 */
trait DungDuLieuThanhToan
{
    protected StripeGiaLap $stripe;

    protected string $webhookSecret = 'whsec_test_bo_kiem_thu';

    protected function setUpThanhToan(): void
    {
        $this->stripe = new StripeGiaLap;
        $this->app->instance(CongStripe::class, $this->stripe);
        config(['services.stripe.webhook_secret' => $this->webhookSecret]);
        // Job gửi thư do MH và NC kiểm riêng. Ở đây chỉ đếm việc được đẩy vào hàng đợi.
        Queue::fake([SendMailEvent::class]);
    }

    protected function taoNguoiDung(string $vaiTro = 'user'): User
    {
        $id = DB::table('nguoi_dung')->insertGetId([
            'ho_ten' => 'Người thử '.$vaiTro,
            'ten_dang_nhap' => 'stripe_'.Str::lower(Str::random(16)),
            'email' => Str::lower(Str::random(12)).'@vi-du.test',
            'mat_khau' => null,
            'vai_tro' => $vaiTro,
        ]);

        return User::query()->findOrFail($id);
    }

    protected function taoDon(User $chu, int $tongTien = 6430000, ?string $han = '+60 minutes', string $trangThai = DonHang::CHO_THANH_TOAN): DonHang
    {
        $bayGio = now()->startOfSecond();
        $id = DB::table('don_hang')->insertGetId([
            'ma_hien_thi_don_hang' => 'XD-TEST-'.Str::upper(Str::random(10)),
            'ma_nguoi_dung' => $chu->getKey(),
            'khoa_yeu_cau_dat_hang' => (string) Str::uuid(),
            'ten_nguoi_nhan' => 'Người nhận',
            'so_dien_thoai_nhan' => '0900000000',
            'dia_chi_giao_hang' => 'Địa chỉ thử',
            'tam_tinh' => $tongTien,
            'phi_van_chuyen' => 0,
            'tong_tien' => $tongTien,
            'trang_thai_don_hang' => $trangThai,
            'ngay_dat' => $bayGio->copy()->subMinute(),
            'han_thanh_toan' => $bayGio->copy()->modify($han),
            'ngay_huy' => $trangThai === DonHang::DA_HUY ? $bayGio : null,
            'ly_do_huy' => $trangThai === DonHang::DA_HUY ? 'Thử' : null,
        ]);

        return DonHang::query()->findOrFail($id);
    }

    protected function moPhien(User $chu, DonHang $don, ?string $khoa = null): TestResponse
    {
        return $this->actingAs($chu, 'sanctum')->postJson(
            '/api/v1/orders/'.$don->ma_hien_thi_don_hang.'/checkout-session',
            ['khoa_yeu_cau' => $khoa ?? 'tra-'.Str::uuid()],
        );
    }

    /** Mở phiên cho đơn và trả về lần thanh toán vừa tạo. */
    protected function thanhToanMoi(?User $chu = null, ?DonHang $don = null): ThanhToan
    {
        $chu ??= $this->taoNguoiDung();
        $don ??= $this->taoDon($chu);
        $res = $this->moPhien($chu, $don);
        $res->assertCreated();

        return ThanhToan::query()->findOrFail((int) $res->json('data.ma_thanh_toan'));
    }

    protected function suKien(string $loai, array $doiTuong, ?string $ma = null, ?int $taoLuc = null): array
    {
        return [
            'id' => $ma ?? 'evt_test_'.Str::random(16),
            'object' => 'event',
            'type' => $loai,
            'created' => $taoLuc ?? time(),
            'livemode' => false,
            'data' => ['object' => $doiTuong],
        ];
    }

    /** Ký payload như Stripe (HMAC-SHA256 trên "t.payload") và gửi vào webhook. */
    protected function guiWebhook(array $suKien, ?string $secret = null): TestResponse
    {
        $payload = json_encode($suKien, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $t = time();
        $chuKy = hash_hmac('sha256', $t.'.'.$payload, $secret ?? $this->webhookSecret);

        return $this->call('POST', '/api/v1/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$t},v1={$chuKy}",
        ], $payload);
    }

    protected function soThongBao(int $maDonHang, ?string $loai = null): int
    {
        return DB::table('thong_bao_thanh_toan')->where('ma_don_hang', $maDonHang)
            ->when($loai, fn ($q) => $q->where('loai_thong_bao', $loai))->count();
    }

    protected function suKienTheoMa(string $maStripe): SuKienWebhookStripe
    {
        return SuKienWebhookStripe::query()->where('ma_su_kien_stripe', $maStripe)->firstOrFail();
    }
}
