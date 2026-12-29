<?php

namespace App\Services\ThanhToan\Stripe;

use Closure;
use RuntimeException;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\RateLimitException;
use Stripe\StripeClient;
use Stripe\StripeObject;

class CongStripeThat implements CongStripe
{
    private ?StripeClient $client = null;

    public function __construct(private readonly ?string $secret) {}

    public function taoPhien(array $thamSo, string $khoaChongLap): array
    {
        return $this->goi(fn (StripeClient $c) => $c->checkout->sessions->create($thamSo, ['idempotency_key' => $khoaChongLap]));
    }

    public function layPhien(string $maPhien): array
    {
        return $this->goi(fn (StripeClient $c) => $c->checkout->sessions->retrieve($maPhien, [
            'expand' => ['payment_intent.latest_charge'],
        ]));
    }

    public function hetHanPhien(string $maPhien): array
    {
        return $this->goi(fn (StripeClient $c) => $c->checkout->sessions->expire($maPhien));
    }

    public function taoHoan(array $thamSo, string $khoaChongLap): array
    {
        return $this->goi(fn (StripeClient $c) => $c->refunds->create($thamSo, ['idempotency_key' => $khoaChongLap]));
    }

    public function layHoan(string $maHoan): array
    {
        return $this->goi(fn (StripeClient $c) => $c->refunds->retrieve($maHoan));
    }

    public function dsHoanTheoPaymentIntent(string $maPaymentIntent): array
    {
        return $this->goi(fn (StripeClient $c) => $c->refunds->all(['payment_intent' => $maPaymentIntent, 'limit' => 100]))['data'] ?? [];
    }

    private function goi(Closure $lenh): array
    {
        try {
            /** @var StripeObject $ketQua */
            $ketQua = $lenh($this->client());

            return $ketQua->toArray();
        } catch (ApiConnectionException|RateLimitException $e) {
            throw new LoiKetNoiStripe($e->getMessage(), 0, $e);
        } catch (ApiErrorException $e) {
            $http = $e->getHttpStatus() ?? 500;
            // 409: yêu cầu khác đang giữ cùng khóa chống lặp (hai tab, hai lượt quét). Kết quả chưa biết, không phải bị từ chối.
            if ($http >= 500 || $http === 409) {
                throw new LoiKetNoiStripe($e->getMessage(), 0, $e);
            }
            throw new LoiYeuCauStripe($e->getMessage(), $e->getStripeCode());
        }
    }

    private function client(): StripeClient
    {
        if (! $this->secret) {
            throw new RuntimeException('Chưa cấu hình STRIPE_SECRET.');
        }

        return $this->client ??= new StripeClient([
            'api_key' => $this->secret,
            'max_network_retries' => 0, // Tự đối soát bằng khóa chống lặp, không để SDK gửi lại ngầm.
        ]);
    }
}
