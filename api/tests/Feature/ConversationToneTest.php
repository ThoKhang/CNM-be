<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Services\Chat\ConversationTopics;
use App\Services\Chat\ShoppingSummary;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ConversationToneTest extends ConversationTestCase
{
    public function test_refinements_answer_the_change_without_repeating_the_same_question(): void
    {
        Http::fake();
        $first = $this->askChat('Đi học dưới 7 triệu', true)['noi_dung'];
        foreach (['đi học', '7.000.000 ₫', '6.400.000 ₫', 'Bạn cao khoảng bao nhiêu?'] as $term) {
            $this->assertSame(1, substr_count($first, $term), $first);
        }
        $color = $this->askChat('chỉ lấy màu đen', true);
        $this->assertSame('tu_van', $color['che_do']);
        $this->assertSame(1, substr_count($color['noi_dung'], 'màu đen'));
        $this->assertStringNotContainsString('Bạn cao', $color['noi_dung']);
        $more = $this->askChat('Nếu tăng lên 10 triệu thì sao?', true);
        $this->assertStringContainsString('mức mới tối đa 10.000.000 ₫', $more['noi_dung']);
        $this->assertStringNotContainsString('7.000.000', $more['noi_dung']);
        $this->assertSame('Đen', $this->state()['bo_loc']['mau_sac']);
        Http::assertNothingSent();
    }

    public function test_greeting_uses_only_the_active_purpose_and_forgets_it_on_clear(): void
    {
        Http::fake();
        $this->askChat('Đi học dưới 7 triệu', true);
        $greeting = $this->askChat('Xin chào', true)['noi_dung'];
        $this->assertStringContainsString('tìm tiếp xe đi học', $greeting);
        $this->assertStringNotContainsString('7.000.000', $greeting);
        $this->askChat('Xóa bộ nhớ', true);
        $this->assertStringNotContainsString('tìm tiếp', $this->askChat('Xin chào', true)['noi_dung']);
        $this->assertStringContainsString('chưa có tiêu chí', $this->askChat('Nhắc lại nhu cầu', true)['noi_dung']);
        $this->assertSame([], $this->askChat('Giải thích kỹ hơn', true)['san_pham']);
        Http::assertNothingSent();
    }

    public function test_summary_uses_only_active_criteria_and_preserves_expiry_versions_and_selection(): void
    {
        Http::fake();
        $this->askChat('Đi học dưới 7 triệu, ưu tiên màu đỏ', true);
        $this->askChat('Chiếc thứ hai', true);
        $before = $this->state();
        $this->travel(4)->minutes();
        foreach (['Tóm tắt nhu cầu của mình', 'Bạn còn nhớ mình cần gì không?', 'Nhắc lại tiêu chí nhé', 'Mình đang lọc theo tiêu chí gì?'] as $question) {
            $summary = $this->askChat($question, true);
            $this->assertSame('xa_giao', $summary['che_do'], $question);
            $this->assertSame([], $summary['san_pham']);
            foreach (['đi học', 'dưới 7.000.000 ₫', 'ưu tiên màu đỏ'] as $term) {
                $this->assertStringContainsString($term, $summary['noi_dung']);
            }
            $this->assertStringNotContainsString('6.490.000', $summary['noi_dung']);
            $after = $this->state();
            foreach (['bo_loc', 'phien_ban_bo_loc', 'ngu_canh_het_han', 'ngu_canh'] as $key) {
                $this->assertSame($before[$key], $after[$key], $key);
            }
        }
        $this->assertSame('CITY-S1-S', $this->askChat('Nó giá bao nhiêu?')['san_pham'][0]['ma_sku']);
        Http::assertNothingSent();
    }

    public function test_short_and_detailed_use_the_same_position_after_a_price_change_and_never_substitute_a_sold_out_bike(): void
    {
        Http::fake();
        $this->askChat('Đi học dưới 7 triệu', true);
        $this->askChat('Chiếc thứ hai', true);
        $short = $this->askChat('Nói ngắn gọn', true);
        $this->assertSame([2], $short['vi_tri_tham_chieu']);
        $this->assertStringContainsString('6.490.000 ₫', $short['noi_dung']);
        $this->assertStringContainsString('minh họa', $short['noi_dung']);
        ProductVariant::where('ma_sku', 'CITY-S1-S')->update(['gia_ban' => 6350000]);
        $detail = $this->askChat('Giải thích kỹ hơn', true);
        $this->assertSame([2], $detail['vi_tri_tham_chieu']);
        $this->assertSame('CITY-S1-S', $detail['san_pham'][0]['ma_sku']);
        $this->assertStringContainsString('6.350.000 ₫', $detail['noi_dung']);
        $this->assertStringContainsString('650.000 ₫', $detail['noi_dung']);
        $this->assertStringContainsString('rẻ hơn Đi Học 01 50.000 ₫', $detail['noi_dung']);
        $this->assertStringNotContainsString('6.490.000', $detail['noi_dung']);
        $this->assertLessThan(mb_strlen($detail['noi_dung']), mb_strlen($short['noi_dung']));
        ProductVariant::where('ma_sku', 'CITY-S1-S')->update(['so_luong_ton' => 0]);
        $unavailable = $this->askChat('Vì sao bạn chọn xe đó?', true);
        $this->assertSame([], $unavailable['san_pham']);
        $this->assertStringContainsString('xe số 2', $unavailable['noi_dung']);
        $this->assertStringNotContainsString('6.350.000', $unavailable['noi_dung']);
        $this->getJson($this->url.'/messages')->assertJsonCount(0, 'data.7.san_pham');
        Http::assertNothingSent();
    }

    public function test_asking_why_keeps_route_context_and_shortening_keeps_limits(): void
    {
        Http::fake();
        $this->askChat('Mỗi ngày mình đạp 15km, đường nhiều dốc', true);
        $this->askChat('Đi học dưới 7 triệu, ưu tiên màu đỏ', true);
        $detail = $this->askChat('Mình chưa hiểu lắm', true);
        $this->assertSame([1], $detail['vi_tri_tham_chieu']);
        foreach (['15 km', 'cấp số nhẹ nhất', 'màu đỏ'] as $term) {
            $this->assertStringContainsString($term, $detail['noi_dung']);
        }
        $short = $this->askChat('Tóm tắt giúp mình', true);
        foreach (['minh họa', 'theo dòng xe', 'màu đỏ'] as $term) {
            $this->assertStringContainsString($term, $short['noi_dung']);
        }
        $this->assertStringNotContainsString('15 km', $short['noi_dung']);
        Http::assertNothingSent();
    }

    public function test_missing_and_revoked_charts_never_produce_a_fit_claim_in_either_style(): void
    {
        Http::fake();
        $this->askChat('Đi học dưới 7 triệu, mình cao 1m75', true);
        $missing = $this->askChat('Nói ngắn gọn', true);
        $this->assertSame('thieu_nguon', $missing['che_do']);
        $this->assertSame([], $missing['san_pham']);
        $chart = $this->publish('co-giant-escape-3');
        $this->askChat('Nếu tăng lên 10 triệu thì sao?', true);
        $result = $this->askChat('Giải thích chi tiết hơn', true);
        $this->assertSame('co-giant-escape-3', $result['nguon'][0]['ma_nguon']);
        $this->assertStringContainsString('175 cm', $result['noi_dung']);
        $this->assertStringContainsString('tham khảo', $result['noi_dung']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $chart->id, $chart->dau_noi_dung, false);
        $reply = $this->askChat('Ngắn gọn hơn', true);
        $this->assertEmpty($reply['san_pham']);
        $this->assertEmpty($reply['nguon']);
        $this->assertStringNotContainsString('khung M', $reply['noi_dung']);
        Http::assertNothingSent();
    }

    public function test_summary_does_not_cross_topics_riders_or_expiry(): void
    {
        Http::fake();
        $this->askChat('đi làm 8,5 km, xe nhẹ, dưới 10 triệu', true);
        $this->askChat('xem mũ bảo hiểm dưới 2 triệu', true);
        $text = $this->askChat('Tóm tắt nhu cầu', true)['noi_dung'];
        $this->assertStringContainsString('mũ bảo hiểm', $text);
        $this->assertStringNotContainsString('đi làm', $text);
        $this->assertStringNotContainsString('8,5 km', $text);
        $this->assertStringContainsString('xem phụ kiện', $this->askChat('Giải thích kỹ hơn', true)['noi_dung']);
        $this->askChat('quay lại xe');
        $this->assertStringContainsString('8,5 km', $this->askChat('tóm tắt nhu cầu')['noi_dung']);
        $this->askChat('Mua cho em trai đi học cao 1m65');
        $text = $this->askChat('Tóm tắt nhu cầu', true)['noi_dung'];
        $this->assertStringContainsString('165 cm', $text);
        $this->assertStringNotContainsString('8,5 km', $text);
        $this->travel(31)->minutes();
        $this->assertStringContainsString('chưa có tiêu chí', $this->askChat('Tóm tắt nhu cầu', true)['noi_dung']);
        $this->assertSame([], $this->askChat('giải thích kỹ hơn', true)['san_pham']);
        Http::assertNothingSent();
    }

    public function test_a_follow_up_does_not_pick_a_bike_from_a_sku_lookup_or_spend_above_the_limit(): void
    {
        Http::fake();
        $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 7 triệu, mình cao 1m75', true);
        $offer = $this->askChat('Xem xe ngoài ngân sách', true);
        $this->assertArrayHasKey('ngoai_ngan_sach', $offer);
        $this->assertEmpty($this->askChat('Giải thích kỹ hơn', true)['san_pham']);
        $this->assertSame(7000000, $this->state()['bo_loc']['gia_den']);
        $this->assertSame('sku', $this->askChat('SKU GES3-A-M', true)['che_do']);
        $this->assertEmpty($this->askChat('Nói ngắn gọn', true)['san_pham']);
        $this->assertSame(7000000, $this->state()['bo_loc']['gia_den']);
        Http::assertNothingSent();
    }

    public function test_accessory_replies_hide_internal_size_placeholders(): void
    {
        $this->askChat('Xem mũ bảo hiểm dưới 2 triệu');
        foreach (['Chiếc đầu tiên', 'Nó có màu trắng không?'] as $input) {
            $reply = $this->askChat($input);
            $this->assertSame('GRMII-A', $reply['san_pham'][0]['ma_sku']);
            $this->assertStringNotContainsString('khong_ap_dung', $reply['noi_dung']);
        }
    }

    public function test_only_whole_commands_match_and_unvalidated_data_is_not_echoed(): void
    {
        foreach (['Tóm tắt nhu cầu rồi cho tôi email', 'Nói ngắn gọn xe dưới 7tr', 'Giải thích kỹ hơn và bỏ bộ lọc'] as $input) {
            $this->assertFalse(ConversationTopics::isLocal($input), $input);
        }
        $this->assertStringNotContainsString('abc@abc.net', ShoppingSummary::describe(['mau_sac' => 'abc@abc.net']));
        $text = ShoppingSummary::describe(['gia_tu' => 5000000, 'gom_gia_tu' => false, 'gia_den' => 7000000, 'gom_gia_den' => true,
            'mau_sac' => 'Đen', 'loai_tru_mau_sac' => ['Trắng'], 'uu_tien_3d' => true]);
        foreach (['trên 5.000.000 ₫', 'tối đa 7.000.000 ₫', 'lọc theo màu đen', 'loại trừ màu trắng', 'ưu tiên mẫu có 3D'] as $term) {
            $this->assertStringContainsString($term, $text);
        }
    }
}
