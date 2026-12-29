<?php

namespace Tests\Feature;

use App\Jobs\SendMailEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CartDatabaseTestCase;

class AdminInventoryOrderTest extends CartDatabaseTestCase
{
    use DatabaseTransactions;

    public function test_order_hold_and_single_release_are_visible_by_display_code(): void
    {
        Queue::fake([SendMailEvent::class]);
        $buyer = User::factory()->create()->refresh();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $id = $this->sku($this->category(), stock: 1)['ma_bien_the'];
        Sanctum::actingAs($buyer, ['orders']);
        $input = [
            'nguon' => 'mua_ngay',
            'ma_dia_chi' => $this->shippingAddress($buyer),
            'dong' => [['ma_bien_the' => $id, 'so_luong' => 1]],
        ];
        $input['ma_bao_gia'] = $this->postJson('/api/v1/checkout/quote', $input)->assertOk()->json('data.ma_bao_gia');
        $code = $this->postJson('/api/v1/orders', $input, ['Idempotency-Key' => (string) Str::uuid()])
            ->assertCreated()->json('data.ma_hien_thi_don_hang');
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $id, 'so_luong_ton' => 0]);

        foreach ([1, 2] as $attempt) {
            $this->postJson("/api/v1/orders/$code/cancel", ['ly_do_huy' => 'Khách đổi ý'])->assertOk();
        }
        Sanctum::actingAs($admin);
        $history = $this->getJson("/api/v1/admin/inventory/$id/history?q=$code")->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonCount(2, 'data')->json('data');
        $this->assertSame(['tra_hang', 'giu_hang'], array_column($history, 'loai_bien_dong'));
        $this->assertSame([1, -1], array_column($history, 'so_luong_thay_doi'));
        $this->assertSame([$code, $code], array_column($history, 'ma_hien_thi_don_hang'));
        $this->assertSame(['da_huy', 'da_huy'], array_column($history, 'trang_thai_don_hang'));
        $this->assertDatabaseHas('bien_the_san_pham', ['ma_bien_the' => $id, 'so_luong_ton' => 1]);
    }
}
