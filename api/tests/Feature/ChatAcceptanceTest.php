<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Services\Chat\ChatRoute;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ChatAcceptanceTest extends ConversationTestCase
{
    public function test_same_sku_has_distinct_live_and_documented_answers_even_with_consent(): void
    {
        Http::fake();
        $this->publish('sp-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu');
        $before = $this->state();
        $price = $this->askChat('SKU GES3-A-M còn hàng không?', true);
        $this->assertSame('mysql', $price['kenh_tra_loi']);
        $this->assertTrue($price['san_pham'][0]['con_hang']);
        $this->assertEmpty($price['nguon']);
        foreach (['SKU GES3-A-M dùng để làm gì?', 'Công dụng của SKU ges3-a-m?', 'GES3-A-M phù hợp với ai?',
            'Xe GES3-A-M có đi học được không?', 'SKU GES3-A-M có phù hợp đi làm không?'] as $query) {
            $reply = $this->askChat($query, true);
            $this->assertSame('sku', $reply['che_do'], $query);
            $this->assertSame('mysql_rag', $reply['kenh_tra_loi']);
            $this->assertSame(['GES3-A-M'], array_column($reply['san_pham'], 'ma_sku'));
            $this->assertSame(['sp-giant-escape-3'], array_column($reply['nguon'], 'ma_nguon'));
            $this->assertSame('S1', $reply['nguon'][0]['nhan']);
            $this->assertStringContainsString('đường nhựa', $reply['noi_dung']);
            $this->assertStringContainsString('[S1]', $reply['noi_dung']);
            $this->assertEquals($before['bo_loc'], $this->state()['bo_loc']);
            $this->assertSame($before['ngu_canh_het_han'], $this->state()['ngu_canh_het_han']);
        }
        Http::assertNothingSent();
    }

    public function test_sku_purpose_does_not_guess_prefix_borrow_other_source_or_mix_price_and_use(): void
    {
        Http::fake();
        $this->publish('sp-giant-escape-3');
        foreach (['SKU GES3 dùng để làm gì?', 'SKU GES3-A- dùng để làm gì?', 'SKU UNKNOWN-9 dùng để làm gì?',
            'SKU GES3-A-M và TM53-A-M dùng để làm gì?', 'SKU GES3-A-M dùng để làm gì và giá bao nhiêu?'] as $query) {
            $reply = $this->askChat($query);
            $this->assertSame('hoi_lai', $reply['che_do'], $query);
            $this->assertSame([], $reply['san_pham']);
            $this->assertSame([], $reply['nguon']);
        }
        $missing = $this->askChat('TM53-A-M dùng để làm gì?');
        $this->assertSame('thieu_nguon', $missing['che_do']);
        $this->assertEmpty($missing['nguon']);
        ProductVariant::where('ma_sku', 'GES3-A-M')->update(['trang_thai_ban' => false]);
        $this->assertSame([], $this->askChat('GES3-A-M dùng để làm gì?')['san_pham']);
        Http::assertNothingSent();
    }

    public function test_sku_purpose_history_refreshes_stock_and_hides_a_withdrawn_description(): void
    {
        Http::fake();
        $source = $this->publish('sp-giant-escape-3');
        $answer = $this->askChat('SKU GES3-A-M dùng để làm gì?');
        $this->assertSame('mysql_rag', $answer['kenh_tra_loi']);
        ProductVariant::where('ma_sku', 'GES3-A-M')->update(['so_luong_ton' => 0, 'gia_ban' => 8123000]);
        $url = $this->url.'/messages';
        $this->getJson($url)->assertOk()->assertJsonPath('data.1.kenh_tra_loi', 'mysql_rag')
            ->assertJsonPath('data.1.noi_dung', $answer['noi_dung'])->assertJsonPath('data.1.nguon.0.nhan', 'S1')
            ->assertJsonPath('data.1.san_pham.0.con_hang', false)->assertJsonPath('data.1.san_pham.0.gia_ban', 8123000);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $source->id, $source->dau_noi_dung, false);
        $this->getJson($url)->assertOk()->assertJsonPath('data.1.che_do', 'thieu_nguon')
            ->assertJsonPath('data.1.nguon', [])->assertJsonPath('data.1.san_pham', [])
            ->assertJsonMissing(['noi_dung' => $answer['noi_dung']]);
        Http::assertNothingSent();
    }

    public function test_asking_about_checkout_as_a_guest_does_not_quote_username_format(): void
    {
        Http::fake();
        $this->publish('faq-ten-dang-nhap');
        $question = 'Tôi có thể đặt xe mà không đăng nhập không?';
        $this->assertSame('thieu_nguon', $this->askChat($question, true)['che_do']);
        $this->publish('faq-gio-hang');
        foreach ([$question, 'Chưa có tài khoản thì đặt hàng được không?', 'Checkout có bắt buộc đăng nhập?',
            'Tôi có phải tạo tài khoản để thanh toán không?', 'Có cần đăng nhập để mua xe không?'] as $input) {
            $reply = $this->askChat($input, true);
            $this->assertSame(['faq-gio-hang'], array_column($reply['nguon'], 'ma_nguon'));
            $this->assertStringContainsString('cần đăng nhập', $reply['noi_dung']);
            $this->assertStringContainsString('ít nhất một dòng', $reply['noi_dung']);
        }
        $this->assertSame('don_cua_toi', $this->askChat('Tra đơn hàng của tôi khi chưa đăng nhập', true)['che_do']);
        Http::assertNothingSent();
    }

    public function test_unrelated_questions_never_replace_the_list_request_height_or_extend_memory(): void
    {
        Http::fake();
        $this->askChat('Xe đi học dưới 7 triệu');
        $before = $this->state();
        $this->travel(1)->minute();
        foreach (['Thời tiết hôm nay thế nào?', 'Ai là tổng thống Mỹ?', 'Viết cho tôi bài thơ về con mèo',
            'Tôi muốn biết lịch thi đấu bóng đá', 'Tỷ giá hôm nay thế nào?', 'Mình cần laptop dưới 20 triệu',
            'Tôi muốn mua điện thoại 8 triệu', 'Tôi đang tìm một chiếc xe lăn dưới 10 triệu'] as $input) {
            $reply = $this->askChat($input, true);
            $this->assertSame('hoi_lai', $reply['che_do']);
            $this->assertStringContainsString('VELO7', $reply['noi_dung']);
            $this->assertEmpty($reply['san_pham']);
            $this->assertEmpty($reply['nguon']);
        }
        $after = $this->state();
        foreach (['bo_loc', 'phien_ban_bo_loc', 'ngu_canh_het_han'] as $key) {
            $this->assertSame($before[$key], $after[$key]);
        }
        $this->assertSame('CITY-S1-S', $this->askChat('Giá xe thứ hai bao nhiêu?')['san_pham'][0]['ma_sku']);
        foreach (['Đi xe dưới thời tiết mưa cần lưu ý gì?', 'Bảo quản xe đạp khi thời tiết ẩm?', 'Tỷ giá thanh toán đơn hàng?'] as $input) {
            $this->assertNotSame(ChatRoute::OutsideScope, ChatRoute::select($input, true));
        }
        Http::assertNothingSent();
    }
}
