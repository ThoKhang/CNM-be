<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\PhienChat;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Chat\ProductReference;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ShoppingTestCase;

final class ProductFollowupTest extends ShoppingTestCase
{
    private const API = '/api/v1/chat/sessions';

    private string $url;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rag.chat_enabled' => true, 'chat.memory_minutes' => 30]);
        $this->reviewer = User::factory()->create(['vai_tro' => 'admin']);
        $this->actingAs(User::factory()->create()->refresh());
        $this->url = self::API.'/'.$this->postJson(self::API)->assertCreated()->json('data.ma_phien_chat');
    }

    private function publish(string $code): NguonTriThuc
    {
        $draft = app(SourceImporter::class)->stage($code);

        return app(KnowledgeReview::class)->decide($this->reviewer, (string) $draft->id, $draft->dau_noi_dung, true);
    }

    private function state(): array
    {
        return $this->getJson($this->url)->assertOk()->json('data');
    }

    private function payload(string $input): array
    {
        $state = $this->state();

        return [
            'ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => $input,
            'phien_ban_bo_loc' => $state['phien_ban_bo_loc'], 'phien_ban_ngu_canh' => $state['phien_ban_ngu_canh'],
        ];
    }

    private function askChat(string $input, bool $public = false): array
    {
        $payload = $this->payload($input);
        if ($public) {
            $payload['xac_nhan_cong_khai'] = true;
        }

        return $this->postJson($this->url.'/messages', $payload)->assertOk()
            ->assertJsonPath('data.phien_ban_ngu_canh', $payload['phien_ban_ngu_canh'] + 1)->json('data');
    }

    public function test_technical_question_selects_exact_model_and_revocation_invalidates_history_and_retries(): void
    {
        $source = $this->publish('sp-trek-marlin-5-gen-3');
        $list = $this->askChat('Xe địa hình');
        $this->assertSame('TM53-A-M', $list['san_pham'][1]['ma_sku']);
        $payload = $this->payload('Chiếc thứ hai sử dụng phanh gì?') + ['xac_nhan_cong_khai' => true];
        $answer = $this->postJson($this->url.'/messages', $payload)->assertOk()->json('data');
        $this->assertSame([2], $answer['vi_tri_tham_chieu']);
        $this->assertSame('sp-trek-marlin-5-gen-3', $answer['nguon'][0]['ma_nguon']);
        $this->assertSame($list['san_pham'][1]['ma_san_pham'], $answer['nguon'][0]['ma_san_pham']);
        $this->assertStringContainsString('Tektro', $answer['noi_dung']);
        $this->assertStringContainsString('[S1]', $answer['noi_dung']);
        $this->assertSame($list['san_pham'][1]['ma_san_pham'], $this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->assertCount(3, $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->postJson($this->url.'/messages', $payload)->assertOk()->assertJsonPath('data.noi_dung', $answer['noi_dung']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $source->id, $source->dau_noi_dung, false);
        $this->postJson($this->url.'/messages', $payload)->assertOk()->assertJsonPath('data.che_do', 'thieu_nguon')
            ->assertJsonPath('data.nguon', [])->assertJsonMissing(['noi_dung' => $answer['noi_dung']]);
        $this->getJson($this->url.'/messages')->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.3.san_pham', [])
            ->assertJsonMissing(['noi_dung' => $answer['noi_dung']]);
        $this->assertSame('thieu_nguon', $this->askChat('Nó dùng phanh gì?', true)['che_do']);
        Http::assertNothingSent();
    }

    public function test_ambiguous_pronoun_asks_and_only_remembers_a_controlled_intent(): void
    {
        $this->publish('sp-trek-marlin-5-gen-3');
        $list = $this->askChat('Xe địa hình');
        $ambiguous = $this->askChat('Chiếc đó dùng phanh gì?', true);
        $this->assertSame('hoi_lai', $ambiguous['che_do']);
        $this->assertSame([], $ambiguous['san_pham']);
        $this->assertEquals(['ma_tin' => $list['ma_tin_nhan'], 'chu_de' => 'tham_chieu', 'vi_tri' => null, 'cho_hoi' => 'phanh'], PhienChat::sole()->ngu_canh);
        $resolved = $this->askChat('Xe số 2', true);
        $this->assertStringContainsString('Phanh', $resolved['noi_dung']);
        $this->assertSame('TM53-A-M', $this->askChat('Mẫu đó còn hàng không?', true)['san_pham'][0]['ma_sku']);
        $this->assertSame('GTL2-A-M', $this->askChat('Con đầu tiên giá bao nhiêu?')['san_pham'][0]['ma_sku']);
        $this->assertSame('CTL5-A-M', $this->askChat('Chiếc cuối cùng có 3D không?')['san_pham'][0]['ma_sku']);
        $this->assertSame(1, $this->state()['phien_ban_bo_loc']);
        Http::assertNothingSent();
    }

    public function test_color_inquiry_is_model_scoped_preserves_sku_and_distinguishes_sold_out(): void
    {
        $this->askChat('Xe địa hình');
        $first = $this->askChat('Con đầu tiên có màu trắng không?');
        $this->assertStringContainsString('Chưa thấy màu Trắng', $first['noi_dung']);
        $red = $this->askChat('Xe thứ hai có màu đỏ không?');
        $this->assertStringContainsString('Đỏ (cỡ M/L)', $red['noi_dung']);
        $this->assertSame('TM53-A-M', $red['san_pham'][0]['ma_sku']);
        ProductVariant::where('ma_sku', 'TM53-B-ML')->update(['so_luong_ton' => 0]);
        $this->assertStringContainsString('hết hàng', $this->askChat('Nó có màu đỏ không?')['noi_dung']);
        ProductVariant::where('ma_sku', 'TM53-B-ML')->update(['trang_thai_ban' => false]);
        $this->assertStringContainsString('Chưa thấy', $this->askChat('Chiếc này có màu đỏ không?')['noi_dung']);
        $this->assertSame(['danh_muc' => 'dia-hinh', 'nhom' => 'xe-dap'], collect($this->state()['bo_loc'])->sortKeys()->all());
    }

    public function test_comparison_uses_original_order_and_live_prices_even_after_an_individual_selection(): void
    {
        $list = $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Xe thứ hai');
        ProductVariant::where('ma_sku', 'GES3-A-M')->update(['gia_ban' => 7100000, 'so_luong_ton' => 0]);
        $result = $this->askChat('So sánh chiếc thứ ba với chiếc thứ nhất.', true);
        $this->assertSame('so_sanh', $result['che_do']);
        $this->assertSame([3, 1], $result['vi_tri_tham_chieu']);
        $this->assertSame(['GES3-A-M', 'DH01-DEN-M-275'], array_column($result['san_pham'], 'ma_sku'));
        $this->assertStringContainsString('hết hàng', $result['noi_dung']);
        $this->assertStringContainsString('700.000 ₫', $result['noi_dung']);
        $this->assertNull($this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->assertSame('hoi_lai', $this->askChat('Nó còn hàng không?')['che_do']);
        $this->assertSame($list['san_pham'][1]['ma_sku'], $this->askChat('Xe thứ hai')['san_pham'][0]['ma_sku']);
        $this->assertSame(10000000, $this->state()['bo_loc']['gia_den']);
        Http::assertNothingSent();
    }

    public function test_two_verified_specifications_have_two_distinct_citations_or_neither(): void
    {
        $this->publish('sp-trek-marlin-5-gen-3');
        $this->askChat('Xe địa hình');
        $input = 'So sánh phanh xe thứ hai với xe thứ ba';
        $incomplete = $this->askChat($input);
        $this->assertSame('thieu_nguon', $incomplete['che_do']);
        $this->assertSame([], $incomplete['nguon']);
        $second = $this->publish('sp-cannondale-trail-5');
        $reply = $this->askChat($input);
        $this->assertSame(['S1', 'S2'], array_column($reply['nguon'], 'nhan'));
        $this->assertSame(array_column($reply['san_pham'], 'ma_san_pham'), array_column($reply['nguon'], 'ma_san_pham'));
        $this->assertStringContainsString('[S2]', $reply['noi_dung']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $second->id, $second->dau_noi_dung, false);
        $this->getJson($this->url.'/messages')->assertOk()->assertJsonPath('data.5.nguon', [])->assertJsonPath('data.5.san_pham', [])
            ->assertJsonMissing(['noi_dung' => $reply['noi_dung']]);
    }

    public function test_fit_checks_remembered_height_actual_frame_and_all_overlapping_sizes(): void
    {
        $this->publish('co-giant-escape-3');
        $this->askChat('Giant Escape 3 cao 170cm');
        $fit = $this->askChat('Chiếc đó có phù hợp với chiều cao của tôi không?', true);
        $this->assertSame('co-giant-escape-3', $fit['nguon'][0]['ma_nguon']);
        $this->assertStringContainsString('S hoặc M', $fit['noi_dung']);
        $this->assertStringContainsString('vùng giao', $fit['noi_dung']);
        $this->assertSame(170, $this->state()['bo_loc']['chieu_cao_cm']);
        $outside = $this->askChat('Xe này có vừa người cao 220 cm không?');
        $this->assertStringContainsString('nằm ngoài', $outside['noi_dung']);
        $this->assertSame(170, $this->state()['bo_loc']['chieu_cao_cm']);
        Http::assertNothingSent();
    }

    public function test_unknown_height_asks_then_resumes_only_on_a_single_measurement(): void
    {
        $this->publish('co-giant-escape-3');
        $this->askChat('Đi học dưới 10 triệu');
        $ask = $this->askChat('Xe thứ ba có vừa với chiều cao của tôi không?');
        $this->assertSame('hoi_lai', $ask['che_do']);
        $fit = $this->askChat('Mình cao 170 cm', true);
        $this->assertSame([3], $fit['vi_tri_tham_chieu']);
        $this->assertSame('co-giant-escape-3', $fit['nguon'][0]['ma_nguon']);
        $this->assertArrayNotHasKey('chieu_cao_cm', $this->state()['bo_loc']);
        $this->assertSame('thieu_nguon', $this->askChat('Xe đầu tiên có vừa người cao 170cm không?')['che_do']);
        Http::assertNothingSent();
    }

    public function test_hidden_positions_never_shift_or_silently_fall_back_to_a_different_model(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Xe đầu tiên');
        ProductVariant::whereIn('ma_sku', ['DH01-DEN-M-275', 'GES3-A-M'])->update(['trang_thai_ban' => false]);
        $this->assertNull($this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        foreach (['Nó giá bao nhiêu?', 'Chiếc cuối', 'Xe thứ tư', 'So sánh xe 1 và 2', 'Xe 2 và xe 2'] as $input) {
            $reply = $this->askChat($input);
            $this->assertSame('hoi_lai', $reply['che_do'], $input);
            $this->assertSame([], $reply['san_pham']);
        }
        $this->assertSame('CITY-S1-S', $this->askChat('Xe thứ hai')['san_pham'][0]['ma_sku']);
    }

    public function test_expiry_and_forgetting_remove_reference_and_never_scan_history(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Chiếc thứ hai');
        $this->travel(30)->minutes();
        $this->assertSame('hoi_lai', $this->askChat('Chiếc đó còn hàng không?')['che_do']);
        $this->askChat('Xe địa hình');
        $this->askChat('Xe số 3');
        $state = $this->state();
        $this->deleteJson($this->url.'/memory', ['phien_ban_bo_loc' => $state['phien_ban_bo_loc'], 'phien_ban_ngu_canh' => $state['phien_ban_ngu_canh']])->assertOk();
        $this->assertSame('hoi_lai', $this->askChat('Xe thứ ba giá bao nhiêu?')['che_do']);
        $this->assertNull(PhienChat::sole()->ngu_canh);
    }

    public function test_same_filters_different_tab_and_forged_positions_are_rejected_before_lookup(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $stale = $this->payload('Chiếc thứ nhất');
        $this->askChat('Chiếc thứ hai');
        $this->postJson($this->url.'/messages', $stale)->assertConflict()->assertJsonPath('code', 'PHIEN_BAN_NGU_CANH_CU');
        $this->postJson($this->url.'/messages', $this->payload('Xe này giá bao nhiêu?') + ['vi_tri_tham_chieu' => [3]])->assertUnprocessable();
        $this->assertSame('CITY-S1-S', $this->askChat('Nó giá bao nhiêu?')['san_pham'][0]['ma_sku']);
        $this->assertSame(6, PhienChat::sole()->messages()->count());
    }

    public function test_mixed_or_unsupported_requests_do_not_turn_into_unrelated_facts(): void
    {
        $this->askChat('Xe địa hình');
        foreach (['Xe thứ hai có phanh gì và bảo hành mấy năm?', 'Xe đầu tiên phanh gì đời 2021?',
            'Chiếc 2 cao 160 cm hay 180 cm?', 'So sánh xe 1 xe 2 xe 3', 'Xe này có giá bao nhiêu và đi được bao xa?'] as $input) {
            $result = $this->askChat($input, true);
            $this->assertSame('hoi_lai', $result['che_do'], $input);
            $this->assertSame([], $result['san_pham']);
        }
        $this->assertSame('don_cua_toi', $this->askChat('Tra đơn hàng của tôi cho xe thứ hai', true)['che_do']);
        $this->assertSame('hoi_lai', $this->askChat('Xe thứ hai giá bao nhiêu?')['che_do']);
        Http::assertNothingSent();
    }

    public function test_reference_to_a_knowledge_answer_keeps_model_but_never_invents_a_variant(): void
    {
        config(['rag.chat_enabled' => false]);
        $source = $this->publish('sp-trek-marlin-5-gen-3');
        $opening = $this->askChat('Trek Marlin 5 Gen 3 dùng phanh gì?', true);
        $this->assertSame('sp-trek-marlin-5-gen-3', $opening['nguon'][0]['ma_nguon']);
        $this->assertSame([], $opening['san_pham']);
        $payload = $this->payload('Nó dùng phuộc gì?');
        $reply = $this->postJson($this->url.'/messages', $payload)->assertOk()->json('data');
        $this->assertStringContainsString('Phuộc', $reply['noi_dung']);
        $this->assertSame('sp-trek-marlin-5-gen-3', $reply['nguon'][0]['ma_nguon']);
        $this->assertSame($reply['nguon'][0]['ma_san_pham'], $this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->postJson($this->url.'/messages', $payload)->assertOk()->assertJsonPath('data.ma_tin_nhan', $reply['ma_tin_nhan']);
        $ask = $this->askChat('Mẫu này có giá bao nhiêu?', true);
        $this->assertSame('hoi_lai', $ask['che_do']);
        $this->assertSame([], $ask['san_pham']);
        $this->assertStringContainsString('SKU', $ask['noi_dung']);
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $source->id, $source->dau_noi_dung, false);
        $this->getJson($this->url.'/messages')->assertOk()->assertJsonPath('data.3.che_do', 'thieu_nguon')
            ->assertJsonMissing(['noi_dung' => $reply['noi_dung']]);
        Http::assertNothingSent();
    }

    public function test_color_and_size_cannot_be_combined_from_two_different_variants(): void
    {
        $this->askChat('Xe địa hình');
        $reply = $this->askChat('Xe thứ hai có màu đỏ và size M không?');
        $this->assertStringContainsString('chưa có', $reply['noi_dung']);
        $this->assertStringContainsString('còn hàng', $this->askChat('Nó có màu đỏ size M/L không?')['noi_dung']);
        $this->assertStringContainsString('còn hàng', $this->askChat('Xe này có size M không?')['noi_dung']);
        ProductVariant::where('ma_sku', 'TM53-B-ML')->update(['so_luong_ton' => 0]);
        $this->assertStringContainsString('hết hàng', $this->askChat('Nó có màu đỏ size M/L không?')['noi_dung']);
        $this->assertSame(1, $this->state()['phien_ban_bo_loc']);
    }

    public function test_reference_and_position_in_the_same_comparison_follow_spoken_order(): void
    {
        $this->askChat('Xe địa hình');
        $this->askChat('Xe thứ hai');
        $this->assertSame([2, 3], $this->askChat('So sánh nó với xe thứ ba')['vi_tri_tham_chieu']);
        $this->askChat('Xe đầu tiên');
        $this->assertSame([3, 1], $this->askChat('So sánh xe thứ ba với chiếc đó')['vi_tri_tham_chieu']);
        $this->assertSame([1, 3], $this->askChat('So sánh chiếc thứ nhất với chiếc thứ ba')['vi_tri_tham_chieu']);
        $this->assertSame('hoi_lai', $this->askChat('Nó có những màu nào?')['che_do']);
        $this->assertStringContainsString('Màu còn hàng', $this->askChat('Xe đạp thứ 2')['noi_dung']);
    }

    public function test_references_are_session_bound_even_if_the_anchor_is_corrupted(): void
    {
        $this->askChat('Xe địa hình');
        $this->askChat('Xe thứ hai');
        $original = PhienChat::sole();
        $this->url = self::API.'/'.$this->postJson(self::API)->assertCreated()->json('data.ma_phien_chat');
        $this->assertSame('hoi_lai', $this->askChat('Nó giá bao nhiêu?')['che_do']);
        $this->askChat('Xe đi học');
        $other = PhienChat::orderByDesc('ma_phien_chat')->firstOrFail();
        $other->ngu_canh = $original->ngu_canh;
        $other->save();
        $this->assertSame([], $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame('hoi_lai', $this->askChat('Xe thứ hai còn hàng không?')['che_do']);
        $this->assertSame(2, $original->fresh()->phien_ban_ngu_canh);
    }

    public function test_references_reload_live_stock_and_never_widen_previous_price_conditions(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Xe thứ ba');
        ProductVariant::where('ma_sku', 'GES3-A-M')->update(['gia_ban' => 6490000]);
        $reply = $this->askChat('Có chiếc nào rẻ hơn nó không?');
        $this->assertSame(6490000, $this->state()['bo_loc']['gia_den']);
        $this->assertFalse($this->state()['bo_loc']['gom_gia_den']);
        $this->assertSame('DH01-DEN-M-275', $reply['san_pham'][0]['ma_sku']);
        $this->assertSame('hoi_lai', $this->askChat('Chiếc thứ ba còn hàng không?')['che_do']);
    }

    public function test_short_questions_reuse_the_chosen_item_while_filter_edits_start_a_new_list(): void
    {
        $this->askChat('Xe địa hình');
        $this->assertSame('hoi_lai', $this->askChat('Giá bao nhiêu?', true)['che_do']);
        $this->askChat('Xe thứ 2');
        ProductVariant::where('ma_sku', 'TM53-A-M')->update(['gia_ban' => 13990000, 'so_luong_ton' => 0]);
        $this->assertStringContainsString('13.990.000', $this->askChat('Giá bao nhiêu?', true)['noi_dung']);
        $this->assertStringContainsString('Hết hàng', $this->askChat('Còn hàng không?', true)['noi_dung']);
        $this->assertSame([2], $this->askChat('Còn phuộc thì sao?', true)['vi_tri_tham_chieu']);
        $this->askChat('mau do');
        $this->assertSame('Đỏ', $this->state()['bo_loc']['mau_sac']);
        $this->assertSame(2, $this->state()['phien_ban_bo_loc']);
        Http::assertNothingSent();
    }

    public function test_sku_lookup_and_regular_messages_do_not_resurrect_old_suggestions(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('SKU GES3-A-S');
        $result = $this->askChat('Nó còn hàng không?');
        $this->assertSame('GES3-A-S', $result['san_pham'][0]['ma_sku']);
        $this->assertFalse($result['san_pham'][0]['con_hang']);
        $this->assertSame('hoi_lai', $this->askChat('Xe thứ hai giá bao nhiêu?')['che_do']);
        $this->postJson($this->url.'/messages', ['ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => 'Chào bạn'])->assertCreated();
        $this->assertSame('hoi_lai', $this->askChat('Xe đầu tiên giá bao nhiêu?')['che_do']);
        $this->assertSame(10000000, $this->state()['bo_loc']['gia_den']);
    }

    public function test_cheaper_request_handles_the_last_position_but_rejects_out_of_range(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Có xe nào rẻ hơn chiếc cuối cùng không?');
        $this->assertSame(ProductVariant::where('ma_sku', 'GES3-A-M')->firstOrFail()->gia_ban, $this->state()['bo_loc']['gia_den']);
        $this->askChat('Bắt đầu lại');
        $this->askChat('Giant Escape 3');
        $this->assertSame('hoi_lai', $this->askChat('Rẻ hơn chiếc thứ tư')['che_do']);
        $this->assertArrayNotHasKey('gia_den', $this->state()['bo_loc']);
    }

    public function test_reference_language_does_not_steal_new_searches_prices_or_product_codes(): void
    {
        foreach (['xe đô thị', 'xe do thi di lam', 'mau do', 'màu đỏ', 'màu đen', 'xe từ 6 tới 8 triệu', 'xe 2 triệu', 'xe 3D', 'xe nam', 'xe nữ', 'Giant Escape 3',
            'Trek Marlin 5 Gen 3', 'Mình cao 1m72', 'SKU GES3-A-M', 'rẻ hơn xe thứ hai'] as $input) {
            $this->assertNull(ProductReference::parse($input), $input);
        }
        foreach (['xe thứ nhất' => 1, 'con dau tien' => 1, 'chiếc 1' => 1, 'xe số 2' => 2, 'mẫu thứ hai' => 2, 'san pham thu ba' => 3,
            'cái thứ 3' => 3, 'xe cuối cùng' => 'cuoi', 'chiếc đó' => 'dang_xem', 'mẫu này' => 'dang_xem', 'nó' => 'dang_xem'] as $pointer => $position) {
            foreach (['giá bao nhiêu' => 'gia', 'còn hàng không' => 'ton', 'có 3D không' => 'co_3d', 'dùng phanh gì' => 'phanh', 'màu gì' => 'mau',
                'sử dụng phuộc gì' => 'phuoc', 'có màu trắng không' => 'mau:Trắng', 'có vừa người cao 1m72 không' => 'vua', 'khung làm bằng gì' => 'khung', 'dùng lốp gì' => 'lop'] as $text => $intent) {
                $reference = ProductReference::parse($pointer.' '.$text);
                $this->assertSame([$position], $reference?->positions, $pointer.' '.$text);
                $this->assertSame($intent, $reference->intent, $pointer.' '.$text);
            }
        }
    }
}
