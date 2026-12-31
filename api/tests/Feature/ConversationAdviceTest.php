<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Services\Chat\ShoppingFilters;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Tests\Support\ConversationTestCase;

final class ConversationAdviceTest extends ConversationTestCase
{
    private const PICK = 'Trong mấy chiếc đó bạn thích chiếc nào nhất?';

    public function test_broad_request_narrows_using_only_missing_details_and_no_external_call(): void
    {
        Http::fake();
        $start = $this->askChat('Mình muốn mua một chiếc xe đạp', true);
        $this->assertSame('hoi_lai', $start['che_do']);
        $this->assertStringContainsString('đi học', $start['noi_dung']);
        $this->assertStringContainsString('ngân sách', $start['noi_dung']);
        $low = $this->askChat('Mình là sinh viên, kinh tế hơi hạn chế', true);
        $this->assertStringContainsString('chi tối đa', $low['noi_dung']);
        $this->assertEquals(['nhom' => 'xe-dap', 'boi_canh_di_xe' => ['tiet_kiem']], $this->state()['bo_loc']);
        $cap = $this->askChat('Dưới 10tr', true);
        $this->assertStringContainsString('giá thấp nhất', $cap['noi_dung']);
        $this->assertStringContainsString('đi làm hay tập thể thao?', $cap['noi_dung']);
        $list = $this->askChat('đy hc', true);
        $this->assertStringContainsString('Bạn cao khoảng bao nhiêu?', $list['noi_dung']);
        $this->assertStringNotContainsString('chi tối đa', $list['noi_dung']);
        $this->assertSame(6400000, $list['san_pham'][0]['gia_ban']);
        $this->assertSame(['di_hoc'], $this->state()['bo_loc']['muc_dich']);
        $this->assertSame(['tiet_kiem'], $this->state()['bo_loc']['boi_canh_di_xe']);
        Http::assertNothingSent();
    }

    public function test_distance_road_hills_and_beginner_cues_survive_followups_without_assuming_a_model(): void
    {
        Http::fake();
        foreach ([
            'Mỗi ngày mình đạp khoảng 15km' => 'đường nhựa hay đường gồ ghề',
            'Nhà mình ở khu vực nhiều dốc' => 'cấp số nhẹ nhất',
            'Chủ yếu đường nhựa' => 'đi học',
            'Mình mới bắt đầu đạp xe' => 'tay phanh',
        ] as $input => $term) {
            $answer = $this->askChat($input, true);
            $this->assertSame('hoi_lai', $answer['che_do'], $input);
            $this->assertSame([], $answer['san_pham']);
            $this->assertStringContainsString($term, $answer['noi_dung']);
        }
        $response = $this->askChat('đi làm tầm 9 triệu', true);
        $this->assertSame('tu_van', $response['che_do']);
        $this->assertStringNotContainsString('đường nhựa hay đường gồ ghề', $response['noi_dung']);
        $filters = $this->state()['bo_loc'];
        $this->assertSame(15, $filters['quang_duong_km']);
        $this->assertEqualsCanonicalizing(['moi_tap', 'doc', 'nhua'], $filters['boi_canh_di_xe']);
        $this->assertSame(['di_lam'], $filters['muc_dich']);
        $this->assertArrayNotHasKey('danh_muc', $filters);
        $this->askChat('Đường bằng, mỗi ngày 8,5km', true);
        $this->assertSame(8.5, $this->state()['bo_loc']['quang_duong_km']);
        $this->assertEqualsCanonicalizing(['moi_tap', 'bang', 'nhua'], $this->state()['bo_loc']['boi_canh_di_xe']);
        $this->askChat('bỏ điều kiện đi xe', true);
        $this->assertArrayNotHasKey('boi_canh_di_xe', $this->state()['bo_loc']);
        $this->assertArrayNotHasKey('quang_duong_km', $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_weight_is_not_guessed_from_material_and_a_new_rider_starts_fresh(): void
    {
        $answer = $this->askChat('Mình thích xe nhẹ, dễ mang lên cầu thang', true);
        $this->assertStringContainsString('chưa có khối lượng', $answer['noi_dung']);
        $this->assertSame(['mang_xe'], $this->state()['bo_loc']['boi_canh_di_xe']);
        $list = $this->askChat('Đi học dưới 10tr 12 km', true);
        $this->assertStringNotContainsString('nhẹ nhất', $list['noi_dung']);
        $this->assertArrayNotHasKey('chat_lieu', $this->state()['bo_loc']);
        $this->askChat('Đổi sang nón bảo hiểm dưới 2 triệu');
        $this->assertArrayNotHasKey('boi_canh_di_xe', $this->state()['bo_loc']);
        $this->assertArrayNotHasKey('quang_duong_km', $this->state()['bo_loc']);
        $this->askChat('quay lại xe');
        $this->assertSame(['mang_xe'], $this->state()['bo_loc']['boi_canh_di_xe']);
        $this->askChat('Mua cho em trai đi học cao 1m65');
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_hoc'], 'chieu_cao_cm' => 165], $this->state()['bo_loc']);
    }

    public function test_budget_revision_keeps_size_and_the_best_pick_is_anchored_to_a_verified_chart(): void
    {
        Http::fake();
        $chart = $this->publish('co-giant-escape-3');
        $this->askChat('Mình muốn mua xe đi học dưới 7 triệu', true);
        $this->askChat('Mình cao 1m75', true);
        $missing = $this->askChat(self::PICK, true);
        $this->assertSame('thieu_nguon', $missing['che_do']);
        $this->assertSame([], $missing['san_pham']);
        $next = $this->askChat('Nếu tăng lên 10 triệu thì sao?', true);
        $this->assertSame(['GES3-A-M'], array_column($next['san_pham'], 'ma_sku'));
        $this->assertStringNotContainsString('Bạn cao khoảng', $next['noi_dung']);
        $state = $this->state();
        $this->assertSame(10000000, $state['bo_loc']['gia_den']);
        $this->assertSame(175, $state['bo_loc']['chieu_cao_cm']);
        $this->assertSame(['di_hoc'], $state['bo_loc']['muc_dich']);
        $pick = $this->askChat(self::PICK, true);
        $this->assertSame('GES3-A-M', $pick['san_pham'][0]['ma_sku']);
        $this->assertSame('co-giant-escape-3', $pick['nguon'][0]['ma_nguon']);
        $this->assertStringContainsString('175 cm', $pick['noi_dung']);
        $this->assertSame($state['bo_loc'], $this->state()['bo_loc']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $chart->id, $chart->dau_noi_dung, false);
        $this->assertSame([], $this->askChat(self::PICK, true)['san_pham']);
        $this->getJson($this->url.'/messages')->assertJsonCount(0, 'data.9.san_pham');
        Http::assertNothingSent();
    }

    public function test_choice_uses_only_live_original_skus_and_preserves_original_positions(): void
    {
        Http::fake();
        $list = $this->askChat('Đi học dưới 10 triệu', true);
        $this->assertCount(3, $list['san_pham']);
        $before = $this->state();
        $payload = $this->payload('Bạn chọn xe nào và vì sao?') + ['xac_nhan_cong_khai' => true];
        $pick = $this->postJson($this->url.'/messages', $payload)->assertOk()->json('data');
        $this->assertSame([1], $pick['vi_tri_tham_chieu']);
        $this->assertStringContainsString('90.000 ₫', $pick['noi_dung']);
        $this->assertStringContainsString('minh họa', $pick['noi_dung']);
        $this->assertSame($before['bo_loc'], $this->state()['bo_loc']);
        ProductVariant::where('ma_sku', 'CITY-S1-S')->update(['gia_ban' => 6300000]);
        $this->postJson($this->url.'/messages', $payload)->assertOk()
            ->assertJsonCount(0, 'data.san_pham')->assertDontSee('90.000');
        $this->getJson($this->url.'/messages')->assertJsonCount(0, 'data.3.san_pham');
        $new = $this->askChat('Mẫu nào phù hợp nhất với mình?', true);
        $this->assertSame([2], $new['vi_tri_tham_chieu']);
        $this->assertSame('CITY-S1-S', $new['san_pham'][0]['ma_sku']);
        $this->assertSame('CITY-S1-S', $this->askChat('Nó giá bao nhiêu?')['san_pham'][0]['ma_sku']);
        $this->assertSame('DH01-DEN-M-275', $this->askChat('Chiếc đầu tiên')['san_pham'][0]['ma_sku']);
        ProductVariant::whereIn('ma_sku', ['CITY-S1-S', 'DH01-DEN-M-275'])->update(['so_luong_ton' => 0]);
        $this->assertSame([3], $this->askChat(self::PICK, true)['vi_tri_tham_chieu']);
        ProductVariant::where('ma_sku', $list['san_pham'][2]['ma_sku'])->update(['gia_ban' => 11000000]);
        $this->assertSame([], $this->askChat(self::PICK, true)['san_pham']);
        Http::assertNothingSent();
    }

    public function test_no_match_suggests_a_choice_but_never_relaxes_without_an_explicit_instruction(): void
    {
        $miss = $this->askChat('Đi học dưới 7 triệu màu trắng, không thích đỏ');
        $this->assertSame('khong_khop', $miss['che_do']);
        $this->assertStringContainsString('bỏ lọc màu', $miss['noi_dung']);
        $this->assertStringContainsString('ngoài ngân sách', $miss['noi_dung']);
        $before = $this->state()['bo_loc'];
        $this->assertSame('Trắng', $before['mau_sac']);
        foreach (['ừ', 'không tăng ngân sách', 'tăng thêm 2 triệu', 'không bỏ màu'] as $text) {
            $this->assertSame([], $this->askChat($text)['san_pham'], $text);
            $this->assertSame($before, $this->state()['bo_loc']);
        }
        $list = $this->askChat('Thử bỏ lọc màu', true);
        $this->assertSame('tu_van', $list['che_do']);
        unset($before['mau_sac']);
        $this->assertEquals($before, $this->state()['bo_loc']);
        foreach ($list['san_pham'] as $card) {
            $this->assertNotSame('Đỏ', $card['mau_sac']);
            $this->assertLessThan(7000000, $card['gia_ban']);
        }
    }

    public function test_invalid_context_is_rejected_and_cannot_give_the_bot_a_shortlist(): void
    {
        foreach ([['quang_duong_km' => 0], ['quang_duong_km' => '15'], ['quang_duong_km' => 1000],
            ['boi_canh_di_xe' => ['doc', 'doc']], ['boi_canh_di_xe' => ['dia chi cua khach']],
            ['nhom' => 'phu-kien', 'quang_duong_km' => 15]] as $bad) {
            $this->assertFalse(ShoppingFilters::valid($bad));
        }
        $this->assertSame('hoi_lai', $this->askChat(self::PICK, true)['che_do']);
        $list = $this->askChat('Đi học dưới 7 triệu, ưu tiên màu đỏ');
        $this->assertStringContainsString('màu đỏ', $list['noi_dung']);
        $this->assertStringContainsString('theo dòng xe', $list['noi_dung']);
        $this->assertArrayNotHasKey('boi_canh_di_xe', $this->ask('tìm xe nhé, đi học')['bo_loc']);
        $this->assertSame('hoi_lai', $this->ask('đi 10km hoặc 20km')['che_do']);
        $this->travel(31)->minutes();
        $this->assertSame([], $this->askChat(self::PICK, true)['san_pham']);
    }

    public function test_units_and_hard_weight_constraints_are_not_interpreted_as_preferences(): void
    {
        $this->askChat('Mình đạp 15km/ngày, đi học dưới 7tr', true);
        $before = $this->state()['bo_loc'];
        $this->assertSame(15, $before['quang_duong_km']);
        foreach (['10-15km', 'xe nhẹ dưới 10 kg', 'xe nặng 9kg', 'đi 25km/h', 'không xóa quãng đường'] as $input) {
            $result = $this->askChat($input, true);
            $this->assertSame('hoi_lai', $result['che_do'], $input);
            $this->assertSame([], $result['san_pham']);
            $this->assertEquals($before, $this->state()['bo_loc']);
        }
        $this->assertSame('tu_van', $this->askChat('Đường nhựa, mình nặng 60 kg')['che_do']);
        $this->assertSame(['nhua'], $this->state()['bo_loc']['boi_canh_di_xe']);
        $this->assertSame('tu_van', $this->askChat('Trong 2 xe đó, nếu là bạn bạn sẽ chọn xe nào?', true)['che_do']);
    }
}
