<?php

namespace Tests\Feature\ThanhToan;

use App\Models\ThanhToan;
use App\Services\ThanhToan\Stripe\CongStripe;
use App\Services\ThanhToan\Stripe\CongStripeThat;
use App\Services\ThanhToan\Stripe\LoiKetNoiStripe;
use App\Services\ThanhToan\Stripe\LoiYeuCauStripe;
use PHPUnit\Framework\Attributes\DataProvider;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;

/** BE-DQ-1, BE-DQ-2 · Phân loại lỗi HTTP của Stripe qua SDK thật, chỉ thay tầng gửi mạng. */
class CongStripeThatTest extends ThanhToanTestCase
{
    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    private function stripeTraVe(int $http, array $loi): CongStripeThat
    {
        ApiRequestor::setHttpClient(new class($http, $loi) implements ClientInterface
        {
            public function __construct(private readonly int $http, private readonly array $loi) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode(['error' => $this->loi]), $this->http, []];
            }
        });

        return new CongStripeThat('sk_test_gia_lap');
    }

    /** @return array<string, array{int, array<string, string>, class-string}> */
    public static function cacLoiStripe(): array
    {
        return [
            'khóa chống lặp đang được xử lý' => [409, ['type' => 'invalid_request_error', 'code' => 'idempotency_key_in_use', 'message' => 'Khóa đang dùng'], LoiKetNoiStripe::class],
            'quá nhiều yêu cầu' => [429, ['type' => 'invalid_request_error', 'code' => 'rate_limit', 'message' => 'Chậm lại'], LoiKetNoiStripe::class],
            'Stripe lỗi máy chủ' => [503, ['type' => 'api_error', 'message' => 'Tạm dừng'], LoiKetNoiStripe::class],
            'tham số sai' => [400, ['type' => 'invalid_request_error', 'code' => 'parameter_invalid_integer', 'message' => 'Sai tham số'], LoiYeuCauStripe::class],
            'cùng khóa khác nội dung' => [400, ['type' => 'idempotency_error', 'message' => 'Khác tham số'], LoiYeuCauStripe::class],
            'không có phiên' => [404, ['type' => 'invalid_request_error', 'code' => 'resource_missing', 'message' => 'Không có'], LoiYeuCauStripe::class],
        ];
    }

    #[DataProvider('cacLoiStripe')]
    public function test_phan_loai_loi_chua_ro_va_loi_bi_tu_choi(int $http, array $loi, string $mongDoi): void
    {
        $this->expectException($mongDoi);

        $this->stripeTraVe($http, $loi)->taoPhien([], 'phien-thanh-toan-1');
    }

    public function test_cau_hinh_stripe_loi_khong_giu_khoa_va_khong_bo_qua_kiem_tra_chu_don(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $khoa = 'tra-sau-cau-hinh';
        $this->app->instance(CongStripe::class, new CongStripeThat('   '));
        $this->moPhien($this->taoNguoiDung(), $don, $khoa)->assertNotFound();
        $this->moPhien($chu, $this->taoDon($chu, han: '-10 seconds'), $khoa)
            ->assertConflict()->assertJsonPath('code', 'DON_HET_HAN');
        $this->moPhien($chu, $don, $khoa)->assertStatus(503)->assertJsonPath('code', 'STRIPE_CHUA_SAN_SANG');
        $this->assertDatabaseMissing('thanh_toan', ['khoa_yeu_cau' => $khoa]);

        $this->app->instance(CongStripe::class, $this->stripe);
        $this->moPhien($chu, $don, $khoa)->assertCreated();
        $this->moPhien($chu, $don, $khoa)->assertOk();
        $this->assertSame(1, $this->stripe->soLanTaoPhienThat);
        $this->assertSame(1, ThanhToan::query()->where('ma_don_hang', $don->getKey())->count());
    }

    public function test_hai_tab_trung_khoa_dang_xu_ly_khong_lam_hong_lan_thu(): void
    {
        $chu = $this->taoNguoiDung();
        $don = $this->taoDon($chu);
        $this->app->instance(CongStripe::class, $this->stripeTraVe(409, [
            'type' => 'invalid_request_error', 'code' => 'idempotency_key_in_use', 'message' => 'Khóa đang dùng',
        ]));

        // Tab kia đang giữ khóa ở Stripe: chưa biết kết quả nên phải báo 202 để FE gọi lại.
        $this->moPhien($chu, $don)->assertStatus(202)->assertJsonPath('data.trang_thai_phien', 'dang_tao');

        $this->assertSame(ThanhToan::CHUA_THANH_TOAN, ThanhToan::query()->where('ma_don_hang', $don->ma_don_hang)->sole()->trang_thai_thanh_toan);
    }
}
