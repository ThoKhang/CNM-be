<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ConversationBudgetTest extends ConversationTestCase
{
    private const REQUEST = 'Xem xe ngoài ngân sách';

    public function test_school_examples_have_stable_positions_and_no_claim_about_height(): void
    {
        $list = $this->askChat('Đi học dưới 7 triệu');
        $sizes = $this->askChat('tôi cao 1m75, tôi nên đi xe nào', true);
        $this->assertTrue($sizes['cho_xem_them']);
        $this->assertSame([], $sizes['san_pham']);
        $this->assertSame(array_column($list['san_pham'], 'ma_sku'), array_column($sizes['mau_tham_khao'], 'ma_sku'));
        $this->assertSame([], $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame($sizes['mau_tham_khao'], $this->getJson($this->url.'/messages')->json('data.3.mau_tham_khao'));
        $this->assertSame($list['noi_dung'], $this->getJson($this->url.'/messages')->json('data.1.noi_dung'));
        $this->assertSame('CITY-S1-S', $this->askChat('Chiếc thứ hai')['san_pham'][0]['ma_sku']);
        $this->assertSame('thieu_nguon', $this->askChat('Nó có vừa với chiều cao của tôi không?')['che_do']);
        $this->assertSame('DH01-DEN-M-275', $this->askChat('Xe đầu tiên giá bao nhiêu?')['san_pham'][0]['ma_sku']);
        $this->assertSame(175, $this->state()['bo_loc']['chieu_cao_cm']);
        Http::assertNothingSent();
    }

    public function test_only_explicit_preview_searches_outside_and_it_does_not_rewrite_budget(): void
    {
        $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu cao 175 cm');
        $before = $this->state();
        $preview = $this->askChat(self::REQUEST, true);
        $this->assertSame(['GES3-A-M'], array_column($preview['san_pham'], 'ma_sku'));
        $this->assertSame('co-giant-escape-3', $preview['nguon'][0]['ma_nguon']);
        $this->assertArrayNotHasKey('xep_hang', $preview['san_pham'][0]);
        $this->assertEquals(['moc_gia' => 7000000, 'chenh_lech' => 1490000], $preview['ngoai_ngan_sach']);
        $this->assertStringContainsString('vượt ngân sách 1.490.000 ₫', $preview['noi_dung']);
        $this->assertSame($before['bo_loc'], $this->state()['bo_loc']);
        $this->assertSame($before['phien_ban_bo_loc'], $this->state()['phien_ban_bo_loc']);
        $kept = $this->askChat('Giữ ngân sách', true);
        $this->assertArrayNotHasKey('cho_xem_them', $kept);
        $this->assertSame(['DH01-DEN-M-275', 'CITY-S1-S'], array_column($kept['mau_tham_khao'], 'ma_sku'));
        $this->assertSame($before['bo_loc'], $this->state()['bo_loc']);
        $accepted = $this->askChat('Tối đa 8.490.000 ₫');
        $this->assertSame(8490000, $this->state()['bo_loc']['gia_den']);
        $this->assertSame('GES3-A-M', $accepted['san_pham'][0]['ma_sku']);
        $this->assertArrayNotHasKey('ngoai_ngan_sach', $accepted);
        Http::assertNothingSent();
    }

    public function test_stale_offer_is_not_replayed_after_price_change_or_revocation(): void
    {
        $chart = $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu cao 175 cm');
        $url = $this->url.'/messages';
        $payload = $this->payload(self::REQUEST);
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.ngoai_ngan_sach.chenh_lech', 1490000);
        $this->getJson($url)->assertJsonPath('data.3.ngoai_ngan_sach.chenh_lech', 1490000);
        ProductVariant::where('ma_sku', 'GES3-A-M')->update(['gia_ban' => 8100000]);
        $this->postJson($url, $payload)->assertOk()->assertJsonMissingPath('data.ngoai_ngan_sach')
            ->assertJsonCount(0, 'data.san_pham')->assertDontSee('1.490.000');
        $this->assertSame(1100000, $this->askChat(self::REQUEST)['ngoai_ngan_sach']['chenh_lech']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $chart->id, $chart->dau_noi_dung, false);
        $this->getJson($url)->assertJsonMissingPath('data.5.ngoai_ngan_sach')->assertJsonCount(0, 'data.5.san_pham')
            ->assertJsonCount(0, 'data.5.nguon')->assertDontSee('1.100.000');
        $this->assertSame([], $this->askChat(self::REQUEST)['san_pham']);
        $revoked = $this->askChat('Giant Escape 3 cao 175 cm dưới 10 triệu');
        $this->assertSame('thieu_nguon', $revoked['che_do']);
        $this->assertArrayNotHasKey('mau_tham_khao', $revoked);
        $this->assertSame('hoi_lai', $this->askChat('Chiếc đầu tiên')['che_do']);
    }

    public function test_equal_price_is_excluded_only_for_an_open_bound_and_no_amount_is_invented(): void
    {
        $this->assertSame('hoi_lai', $this->askChat(self::REQUEST)['che_do']);
        $miss = $this->askChat('Đi học dưới 6.400.000 đồng');
        $this->assertSame('khong_khop', $miss['che_do']);
        $this->assertTrue($miss['cho_xem_them']);
        $equal = $this->askChat('Xem xe vượt ngân sách');
        $this->assertSame(0, $equal['ngoai_ngan_sach']['chenh_lech']);
        $this->assertStringContainsString('bằng đúng mốc', $equal['noi_dung']);
        $this->askChat('Tối đa 6.400.000 đồng');
        $this->assertSame(90000, $this->askChat(self::REQUEST)['ngoai_ngan_sach']['chenh_lech']);
    }

    public function test_hidden_example_is_not_replaced_and_other_filters_are_never_relaxed(): void
    {
        $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu cao 175 cm');
        ProductVariant::where('ma_sku', 'DH01-DEN-M-275')->update(['trang_thai_ban' => false]);
        $this->getJson($this->url.'/messages')->assertJsonMissingPath('data.1.mau_tham_khao');
        $this->assertSame([], $this->askChat('Xe đầu tiên')['san_pham']);
        $this->askChat('Chỉ lấy màu xanh nhạt');
        $this->assertSame([], $this->askChat(self::REQUEST)['san_pham']);
        $this->assertSame('Xanh nhạt', $this->state()['bo_loc']['mau_sac']);
        $this->deleteJson($this->url.'/memory', array_intersect_key($this->state(), array_flip(['phien_ban_ngu_canh', 'phien_ban_bo_loc'])))->assertOk();
        $this->assertSame('hoi_lai', $this->askChat(self::REQUEST)['che_do']);
        $this->assertSame([], $this->state()['bo_loc']);
    }

    public function test_removing_a_color_is_optional_and_retains_price_and_height(): void
    {
        $this->publish('co-giant-escape-3');
        $this->assertSame('khong_khop', $this->askChat('Đi học dưới 9 triệu cao 175 cm màu đỏ')['che_do']);
        $kept = $this->askChat('Giữ ngân sách');
        $this->assertStringContainsString('bỏ lọc màu', $kept['noi_dung']);
        $this->assertSame('Đỏ', $this->state()['bo_loc']['mau_sac']);
        $this->assertSame('GES3-A-M', $this->askChat('Bỏ lọc màu', true)['san_pham'][0]['ma_sku']);
        $state = $this->state()['bo_loc'];
        $this->assertSame(175, $state['chieu_cao_cm']);
        $this->assertSame(9000000, $state['gia_den']);
        $this->assertArrayNotHasKey('mau_sac', $state);
        Http::assertNothingSent();
    }
}
