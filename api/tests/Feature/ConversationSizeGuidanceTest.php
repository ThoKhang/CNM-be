<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\TinNhanChat;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ConversationSizeGuidanceTest extends ConversationTestCase
{
    public function test_school_budget_height_and_style_keep_filters_without_promising_a_fit(): void
    {
        $this->publish('co-giant-escape-3');
        $first = $this->askChat('Đi học dưới 7 triệu');
        $this->assertSame(['DH01-DEN-M-275', 'CITY-S1-S'], array_column($first['san_pham'], 'ma_sku'));
        $size = $this->askChat('tôi cao 1m75, tôi nên đi xe nào', true);
        $style = $this->askChat('tôi là học sinh, tôi muốn có một chiếc xe đẹp để đi học', true);
        foreach ([$size, $style] as $answer) {
            $this->assertSame('thieu_nguon', $answer['che_do']);
            $this->assertSame([], $answer['san_pham']);
            $this->assertSame([], $answer['nguon']);
            $this->assertArrayNotHasKey('doi_chieu_khung', $answer);
            foreach (['175 cm', 'Đi Học 01', 'City S1 Classic', 'minh họa', 'đi học dưới 7.000.000 ₫'] as $term) {
                $this->assertStringContainsString($term, $answer['noi_dung']);
            }
            $this->assertStringNotContainsString('Giant Escape', $answer['noi_dung']);
        }
        $this->assertStringContainsString('khung M', $size['noi_dung']);
        $this->assertStringContainsString('khung S', $size['noi_dung']);
        $this->assertStringContainsString('đen hay xanh nhạt', $style['noi_dung']);
        $state = $this->state();
        $this->assertSame(175, $state['bo_loc']['chieu_cao_cm']);
        $this->assertSame(7000000, $state['bo_loc']['gia_den']);
        $this->assertFalse($state['bo_loc']['gom_gia_den']);
        $this->assertSame(['di_hoc'], $state['bo_loc']['muc_dich']);
        $this->assertSame([], $state['ngu_canh']['goi_y_gan_nhat']);
        $history = $this->getJson($this->url.'/messages')->assertOk()->json('data');
        $this->assertStringNotContainsString('Gợi ý trước đây', $history[1]['noi_dung']);
        $this->assertSame($size['noi_dung'], $history[3]['noi_dung']);
        $this->assertSame($style['noi_dung'], $history[5]['noi_dung']);
        $color = $this->askChat('Tôi thích màu đen');
        $this->assertStringContainsString('Đi Học 01 màu đen', $color['noi_dung']);
        $this->assertStringNotContainsString('City S1', $color['noi_dung']);
        $this->assertSame([], $color['san_pham']);
        $verified = $this->askChat('Tối đa 9 triệu');
        $this->assertSame(['GES3-A-M'], array_column($verified['san_pham'], 'ma_sku'));
        $this->assertSame('co-giant-escape-3', $verified['nguon'][0]['ma_nguon']);
        Http::assertNothingSent();
    }

    public function test_history_and_retries_drop_stale_descriptions_and_current_queries_respect_stock(): void
    {
        $this->askChat('Đi học dưới 7 triệu, cao 175 cm');
        $payload = $this->payload('Mình muốn một chiếc xe đẹp');
        $url = $this->url.'/messages';
        $reply = $this->postJson($url, $payload)->assertOk()->json('data');
        $this->assertStringContainsString('đen hay xanh nhạt', $reply['noi_dung']);
        ProductVariant::where('ma_sku', 'CITY-S1-S')->update(['so_luong_ton' => 0]);
        $retry = $this->postJson($url, $payload)->assertOk()->json('data');
        $this->assertSame($reply['ma_tin_nhan'], $retry['ma_tin_nhan']);
        $this->assertStringNotContainsString('City S1', $retry['noi_dung']);
        $this->assertSame(4, TinNhanChat::count());
        $current = $this->askChat('Xe đẹp để đi học');
        $this->assertStringNotContainsString('City S1', $current['noi_dung']);
        $this->assertStringContainsString('Đi Học 01', $current['noi_dung']);
        ProductVariant::where('ma_sku', 'DH01-DEN-M-275')->update(['gia_ban' => 7000000]);
        $this->getJson($url)->assertOk()->assertDontSee('City S1')->assertDontSee('DH01');
        $this->assertStringNotContainsString('Đi Học 01', $this->getJson($url)->json('data.5.noi_dung'));
        $this->assertSame('khong_khop', $this->askChat('Đi học dưới 7 triệu')['che_do']);
        Http::assertNothingSent();
    }

    public function test_a_known_frame_outside_the_height_range_is_never_described_as_missing(): void
    {
        $this->publish('co-giant-escape-3');
        $reply = $this->askChat('Đi học dưới 9 triệu cao 130 cm');
        $this->assertSame('thieu_nguon', $reply['che_do']);
        $this->assertSame([], $reply['san_pham']);
        $this->assertStringNotContainsString('Giant Escape', $reply['noi_dung']);
        $this->assertStringContainsString('Đi Học 01', $reply['noi_dung']);
    }
}
