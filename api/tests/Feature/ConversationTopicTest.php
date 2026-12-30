<?php

namespace Tests\Feature;

use App\Models\PhienChat;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Chat\ConversationMemoryService;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ConversationTestCase;

final class ConversationTopicTest extends ConversationTestCase
{
    public function test_round_trip_switches_filters_without_reusing_old_price_stock_or_positions(): void
    {
        $original = $this->askChat('Đi học dưới 10 triệu');
        $bike = $this->state()['bo_loc'];
        $this->askChat('Chiếc thứ hai');
        $this->askChat('Chuyển sang mũ bảo hiểm dưới 2 triệu', true);
        $accessory = $this->state();
        $this->assertSame('xe-dap', $accessory['ngu_canh']['nhom_tam_luu']);
        $this->assertSame(2000000, $accessory['bo_loc']['gia_den']);
        $this->assertArrayNotHasKey('muc_dich', $accessory['bo_loc']);
        $this->assertArrayNotHasKey('tam_luu', $accessory['ngu_canh']);
        $this->assertEqualsCanonicalizing(['bo_loc', 'het_han'], array_keys(PhienChat::sole()->ngu_canh['tam_luu']));

        ProductVariant::where('ma_sku', $original['san_pham'][0]['ma_sku'])->update(['trang_thai_ban' => false]);
        ProductVariant::where('ma_sku', $original['san_pham'][1]['ma_sku'])->update(['so_luong_ton' => 0]);
        ProductVariant::where('ma_sku', $original['san_pham'][2]['ma_sku'])->update(['gia_ban' => 4100000]);
        $back = $this->askChat('Quay lại tìm xe', true);
        $this->assertSame($bike, $this->state()['bo_loc']);
        $this->assertSame('phu-kien', $this->state()['ngu_canh']['nhom_tam_luu']);
        $this->assertNull($this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->assertSame('GES3-A-M', $back['san_pham'][0]['ma_sku']);
        $this->assertSame(4100000, (int) $back['san_pham'][0]['gia_ban']);
        $this->assertEmpty(array_intersect(['DH01-DEN-M-275', 'CITY-S1-S'], array_column($back['san_pham'], 'ma_sku')));
        $this->assertSame('GES3-A-M', $this->askChat('Chiếc đầu tiên')['san_pham'][0]['ma_sku']);
        $this->askChat('Trở lại phụ kiện');
        $this->assertSame($accessory['bo_loc'], $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_switching_is_distinct_from_a_short_refinement_and_a_return_with_new_budget(): void
    {
        $this->askChat('Đi học dưới 10 triệu màu đen');
        $this->askChat('Bơm tay', true);
        $this->assertSame('Đen', $this->state()['bo_loc']['mau_sac']);
        $this->assertSame(10000000, $this->state()['bo_loc']['gia_den']);
        $this->askChat('Quay lại chủ đề trước');
        $this->askChat('Chuyển sang phụ kiện', true);
        $this->assertEquals(['nhom' => 'phu-kien', 'mau_sac' => 'Đen'], $this->state()['bo_loc']);
        $this->askChat('Trở lại danh sách xe lúc nãy, dưới 8 triệu', true);
        $this->assertEquals(['muc_dich' => ['di_hoc'], 'mau_sac' => 'Đen', 'nhom' => 'xe-dap',
            'gia_den' => 8000000, 'gom_gia_den' => false], $this->state()['bo_loc']);
        $this->askChat('Chuyển sang mũ bảo hiểm, giữ ngân sách, bỏ màu');
        $this->assertSame(8000000, $this->state()['bo_loc']['gia_den']);
        $this->assertArrayNotHasKey('mau_sac', $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_unparseable_or_conflicting_resume_does_not_mutate_filters(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->askChat('Chuyển sang phụ kiện');
        $filters = $this->state()['bo_loc'];
        foreach (['Quay lại xe, dưới 8', 'Quay lại xe, mũ bảo hiểm', 'Đừng quay lại xe'] as $question) {
            $this->assertSame('hoi_lai', $this->askChat($question, true)['che_do']);
            $this->assertSame($filters, $this->state()['bo_loc']);
            $this->assertSame('xe-dap', $this->state()['ngu_canh']['nhom_tam_luu']);
        }
        $this->askChat('Quay lại xe');
        $this->assertSame(10000000, $this->state()['bo_loc']['gia_den']);
        Http::assertNothingSent();
    }

    public function test_pause_and_order_break_selection_and_price_anchor_but_not_search(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $filters = $this->state()['bo_loc'];
        $this->askChat('Chiếc thứ hai');
        $this->askChat('Tạm dừng tìm xe', true);
        $this->assertSame([], $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame('hoi_lai', $this->askChat('Nó còn hàng không?')['che_do']);
        $this->assertSame('tu_van', $this->askChat('Xem lại danh sách', true)['che_do']);
        $this->assertSame('don_cua_toi', $this->askChat('Quay lại đơn hàng của tôi', true)['che_do']);
        $this->assertSame('hoi_lai', $this->askChat('Rẻ hơn xe thứ hai')['che_do']);
        $this->assertSame('tu_van', $this->askChat('Tiếp tục tư vấn xe')['che_do']);
        $this->assertSame($filters, $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_public_knowledge_and_sku_focus_are_distinct_from_saved_shopping_criteria(): void
    {
        config(['rag.chat_enabled' => false]);
        $this->publish('sp-trek-marlin-5-gen-3');
        $this->askChat('Đi học dưới 10 triệu');
        $bike = $this->state()['bo_loc'];
        $this->askChat('Chuyển sang phụ kiện');
        $until = $this->state()['ngu_canh_het_han'];
        $this->travel(3)->minutes();
        $this->askChat('Trek Marlin 5 Gen 3 dùng phanh gì?', true);
        $this->assertSame('kien_thuc', $this->state()['ngu_canh']['chu_de']);
        $this->assertSame($until, $this->state()['ngu_canh_het_han']);
        $this->askChat('SKU TM53-A-M');
        $this->assertSame($until, $this->state()['ngu_canh_het_han']);
        $this->assertSame('hoi_lai', $this->askChat('Đổi mẫu')['che_do']);
        $this->askChat('Quay lại mua xe', true);
        $this->assertSame($bike, $this->state()['bo_loc']);
        $this->assertSame('tu_van', $this->state()['ngu_canh']['chu_de']);
        Http::assertNothingSent();
    }

    public function test_resume_uses_current_size_sources_and_rejects_a_revoked_chart(): void
    {
        $source = $this->publish('co-giant-escape-3');
        $opening = $this->askChat('Giant Escape 3 cao 170 cm');
        $this->assertNotEmpty($opening['san_pham']);
        $this->askChat('Chuyển sang phụ kiện');
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $source->id, $source->dau_noi_dung, false);
        $back = $this->askChat('Quay lại xe đạp');
        $this->assertSame('thieu_nguon', $back['che_do']);
        $this->assertSame([], $back['san_pham']);
        $this->assertSame([], $back['nguon']);
        $this->assertSame(170, $this->state()['bo_loc']['chieu_cao_cm']);
        $this->assertSame('hoi_lai', $this->askChat('Chiếc đầu tiên')['che_do']);
    }

    public function test_model_change_replaces_model_and_frame_but_preserves_other_constraints(): void
    {
        $this->askChat('Giant Escape 3 đi học dưới 20 triệu khung M, cao 170 cm');
        $this->askChat('Đổi sang Trek Marlin 5 Gen 3', true);
        $filters = $this->state()['bo_loc'];
        $this->assertSame(['trek-marlin-5-gen-3'], $filters['mau_xe']);
        $this->assertArrayNotHasKey('kich_thuoc_khung', $filters);
        $this->assertSame(170, $filters['chieu_cao_cm']);
        $this->assertSame(20000000, $filters['gia_den']);
        $this->assertSame(['di_hoc'], $filters['muc_dich']);
        $this->askChat('Khung M');
        $this->askChat('Đổi sang Giant Escape 3, giữ khung');
        $this->assertSame('M', $this->state()['bo_loc']['kich_thuoc_khung']);
        Http::assertNothingSent();
    }

    public function test_other_model_excludes_whole_selected_product_or_the_whole_shortlist_for_one_query(): void
    {
        $list = $this->askChat('Xe địa hình');
        $this->askChat('Chiếc thứ hai');
        $other = $this->askChat('Cho xem mẫu khác', true);
        $ids = array_column($other['san_pham'], 'ma_san_pham');
        $this->assertNotEmpty($ids);
        $this->assertNotContains($list['san_pham'][1]['ma_san_pham'], $ids);
        $this->assertContains($list['san_pham'][0]['ma_san_pham'], $ids);
        $more = $this->askChat('Đổi mẫu', true);
        $this->assertNotEmpty($more['san_pham']);
        $this->assertEmpty(array_intersect($ids, array_column($more['san_pham'], 'ma_san_pham')));
        $this->assertSame($list['san_pham'], $this->askChat('Xem lại danh sách')['san_pham']);
        $this->assertSame('dia-hinh', $this->state()['bo_loc']['danh_muc']);
        Http::assertNothingSent();
    }

    public function test_changing_rider_starts_clean_even_when_new_height_is_unknown_or_conflicting(): void
    {
        $this->askChat('Đi học dưới 10 triệu, cao 170cm');
        $this->askChat('Chuyển sang phụ kiện dưới 1 triệu');
        $this->askChat('Đổi người lái, cao 165 cm, đi làm', true);
        $this->assertEquals(['nhom' => 'xe-dap', 'chieu_cao_cm' => 165, 'muc_dich' => ['di_lam']], $this->state()['bo_loc']);
        $this->assertArrayNotHasKey('nhom_tam_luu', $this->state()['ngu_canh']);
        $this->assertSame('hoi_lai', $this->askChat('Quay lại phụ kiện')['che_do']);
        $this->askChat('Bơm tay');
        $this->assertSame('hoi_lai', $this->askChat('Mua cho bạn gái', true)['che_do']);
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertNull(PhienChat::sole()->ngu_canh);
        $this->askChat('Đi học');
        $this->askChat('Tôi cao 170 cm, mua cho em trai cao 155 cm');
        $this->assertSame([], $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_natural_language_reset_and_reset_with_sku_remove_both_groups_even_after_a_pause(): void
    {
        $this->askChat('Xe địa hình');
        $this->askChat('Chuyển sang phụ kiện');
        $this->askChat('Đừng bắt đầu lại');
        $this->askChat('Không đổi người lái');
        $this->assertSame('xe-dap', $this->state()['ngu_canh']['nhom_tam_luu']);
        $this->askChat('Làm lại từ đầu', true);
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertNull(PhienChat::sole()->ngu_canh_het_han);
        $this->assertSame('hoi_lai', $this->askChat('Quay lại xe')['che_do']);
        $this->askChat('Đi làm');
        $this->askChat('Bơm tay');
        $this->assertSame('sku', $this->askChat('Bắt đầu lại, SKU GES3-A-M')['che_do']);
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertArrayNotHasKey('nhom_tam_luu', $this->state()['ngu_canh']);
        Http::assertNothingSent();
    }

    public function test_forgetting_height_while_buying_accessories_removes_the_parked_measurement(): void
    {
        $this->askChat('Đi học cao 170 cm dưới 10 triệu');
        $this->askChat('Chuyển sang phụ kiện');
        $this->askChat('Quên chiều cao');
        $this->assertArrayNotHasKey('chieu_cao_cm', PhienChat::sole()->ngu_canh['tam_luu']['bo_loc']);
        $this->askChat('Quay lại xe');
        $filters = $this->state()['bo_loc'];
        $this->assertArrayNotHasKey('chieu_cao_cm', $filters);
        $this->assertSame(['di_hoc'], $filters['muc_dich']);
        $this->assertSame(10000000, $filters['gia_den']);
    }

    public function test_saved_scope_expires_independently_without_losing_the_new_list_or_touching_history(): void
    {
        $this->askChat('Đi học cao 170 cm');
        $deadline = now()->addMinutes(30);
        $this->travel(26)->minutes();
        $this->askChat('Chuyển sang phụ kiện');
        $this->travel(2)->minutes();
        $this->askChat('Mũ bảo hiểm');
        $state = $this->state();
        $this->assertSame($deadline->timestamp, PhienChat::sole()->ngu_canh['tam_luu']['het_han']);
        $last = PhienChat::sole()->ngay_cap_nhat;
        $this->travelTo($deadline);
        $this->assertArrayNotHasKey('nhom_tam_luu', $this->state()['ngu_canh']);
        $this->assertArrayHasKey('tam_luu', PhienChat::sole()->ngu_canh);
        $memory = app(ConversationMemoryService::class);
        $this->assertSame(1, $memory->prune());
        $this->assertSame(0, $memory->prune());
        $this->assertArrayNotHasKey('tam_luu', PhienChat::sole()->ngu_canh);
        $this->assertTrue($last->equalTo(PhienChat::sole()->ngay_cap_nhat));
        $this->assertSame($state['ngu_canh']['goi_y_gan_nhat'], $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertNotEmpty($this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame('hoi_lai', $this->askChat('Quay lại xe')['che_do']);
        $this->assertSame($state['bo_loc'], $this->state()['bo_loc']);
        $this->travel(30)->minutes();
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertSame('hoi_lai', $this->askChat('Xem lại danh sách')['che_do']);
    }

    public function test_newer_tab_wins_and_replaying_a_resume_after_delete_cannot_recreate_memory(): void
    {
        $this->askChat('Đi học');
        $this->askChat('Chuyển sang phụ kiện');
        $stale = $this->payload('Quay lại xe');
        $this->askChat('Tạm dừng tìm phụ kiện');
        $this->postJson($this->url.'/messages', $stale)->assertConflict()->assertJsonPath('code', 'PHIEN_BAN_NGU_CANH_CU');
        $resume = $this->payload('Quay lại xe');
        $first = $this->postJson($this->url.'/messages', $resume)->assertOk()->json('data.ma_tin_nhan');
        $state = $this->state();
        $this->deleteJson($this->url.'/memory', array_intersect_key($state, array_flip(['phien_ban_bo_loc', 'phien_ban_ngu_canh'])))->assertOk();
        $this->postJson($this->url.'/messages', $resume)->assertOk()->assertJsonPath('data.ma_tin_nhan', $first);
        $this->assertSame(8, PhienChat::sole()->messages()->count());
        $this->assertNull(PhienChat::sole()->ngu_canh);
        $this->assertSame('hoi_lai', $this->askChat('Quay lại phụ kiện')['che_do']);
        $this->assertSame([], $this->state()['bo_loc']);
    }

    public function test_group_memory_is_session_local_server_owned_and_rejects_extra_fields(): void
    {
        $this->askChat('Đi học dưới 12 triệu');
        $this->askChat('Chuyển sang phụ kiện');
        $payload = $this->payload('Quay lại xe');
        $this->postJson($this->url.'/messages', $payload + ['tam_luu' => ['bo_loc' => ['mau_sac' => 'Đen']]])->assertUnprocessable();
        $chat = PhienChat::sole();
        $pointer = $chat->ngu_canh;
        $pointer['tam_luu']['bo_loc']['dia_chi'] = 'du-lieu-khong-duoc-tra';
        $chat->ngu_canh = $pointer;
        $chat->save();
        $this->getJson($this->url)->assertOk()->assertJsonMissingPath('data.ngu_canh.nhom_tam_luu')
            ->assertDontSee('du-lieu-khong-duoc-tra');
        $this->assertSame('hoi_lai', $this->askChat('Quay lại xe')['che_do']);
        $this->assertSame(['nhom' => 'phu-kien'], $this->state()['bo_loc']);
        $this->askChat('Đi làm');
        $this->assertSame('phu-kien', $this->state()['ngu_canh']['nhom_tam_luu']);
        $old = $this->url;
        $this->url = self::API.'/'.$this->postJson(self::API)->assertCreated()->json('data.ma_phien_chat');
        $this->assertSame('hoi_lai', $this->askChat('Quay lại phụ kiện')['che_do']);
        $this->actingAs(User::factory()->create()->refresh());
        $this->getJson($old)->assertNotFound();
        $this->postJson($old.'/messages', $payload)->assertNotFound();
    }

    public function test_plain_message_does_not_switch_topics_or_allow_reusing_a_pending_reference(): void
    {
        $this->askChat('Đi học');
        $this->askChat('Chuyển sang phụ kiện');
        $until = $this->state()['ngu_canh_het_han'];
        $this->travel(2)->minutes();
        $this->postJson($this->url.'/messages', ['ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => 'Quay lại xe'])->assertCreated();
        $state = $this->state();
        $this->assertSame(['nhom' => 'phu-kien'], $state['bo_loc']);
        $this->assertSame($until, $state['ngu_canh_het_han']);
        $this->assertSame([], $state['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame('hoi_lai', $this->askChat('Chiếc thứ hai')['che_do']);
        $this->askChat('Quay lại xe');
        $this->assertSame(['di_hoc'], $this->state()['bo_loc']['muc_dich']);
    }

    public function test_an_ordinal_does_not_cross_groups_or_apply_a_bike_fit_to_accessories(): void
    {
        $this->askChat('Xe địa hình');
        $group = $this->askChat('Chuyển sang phụ kiện', true);
        $second = $this->askChat('Phụ kiện thứ hai giá bao nhiêu?', true);
        $this->assertSame($group['san_pham'][1]['ma_sku'], $second['san_pham'][0]['ma_sku']);
        $this->assertStringNotContainsString('Xe 2', $second['noi_dung']);
        $this->assertSame('hoi_lai', $this->askChat('Chiếc thứ hai có vừa người cao 170 cm không?', true)['che_do']);
        $this->assertArrayNotHasKey('chieu_cao_cm', $this->state()['bo_loc']);
        $this->assertSame('hoi_lai', $this->askChat('Xe thứ hai giá bao nhiêu?', true)['che_do']);
        $this->askChat('Quay lại xe');
        $this->assertSame([], $this->askChat('Phụ kiện số 1 còn hàng không?', true)['san_pham']);
        Http::assertNothingSent();
    }

    public function test_mixed_position_and_new_rider_cannot_silently_reuse_previous_measurements(): void
    {
        $this->askChat('Đi học dưới 10 triệu cao 170 cm');
        $this->askChat('Chuyển sang phụ kiện');
        $answer = $this->askChat('Mua chiếc thứ hai cho em trai', true);
        $this->assertSame('hoi_lai', $answer['che_do']);
        $this->assertSame([], $answer['san_pham']);
        $this->assertNull(PhienChat::sole()->ngu_canh);
        $this->assertSame([], $this->state()['bo_loc']);
        $this->askChat('Mua cho em trai đi học cao 160 cm');
        $this->askChat('Không mua cho em trai nữa, giờ mua cho tôi đi làm cao 170 cm');
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_lam'], 'chieu_cao_cm' => 170], $this->state()['bo_loc']);
        Http::assertNothingSent();
    }

    public function test_lookup_of_a_single_sku_followed_by_pronoun_does_not_seed_a_different_search(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $original = $this->state()['bo_loc'];
        $this->askChat('SKU TM53-A-M');
        $this->assertSame('TM53-A-M', $this->askChat('Nó còn hàng không?')['san_pham'][0]['ma_sku']);
        $this->assertSame('hoi_lai', $this->askChat('Đổi mẫu')['che_do']);
        $this->assertSame($original, $this->state()['bo_loc']);
        $this->assertSame('tu_van', $this->askChat('Quay lại mua xe')['che_do']);
    }

    public function test_implicit_no_result_and_an_explicit_fresh_start_do_not_recover_an_old_budget(): void
    {
        $this->askChat('Đi học dưới 10 triệu');
        $this->assertSame('khong_khop', $this->askChat('Chuyển sang bơm tay dưới 10k')['che_do']);
        $this->assertSame('tu_van', $this->askChat('Quay lại tìm xe')['che_do']);
        $this->assertSame('khong_khop', $this->askChat('Trở lại phụ kiện')['che_do']);
        $this->assertSame(10000, $this->state()['bo_loc']['gia_den']);
        $this->askChat('Bắt đầu lại, xe địa hình');
        $this->assertEquals(['nhom' => 'xe-dap', 'danh_muc' => 'dia-hinh'], $this->state()['bo_loc']);
        $this->assertArrayNotHasKey('nhom_tam_luu', $this->state()['ngu_canh']);
        $this->assertSame('hoi_lai', $this->askChat('Quay lại phụ kiện')['che_do']);
    }

    public function test_an_alternative_can_tighten_budget_without_relaxing_group_or_losing_focus_to_another_sku(): void
    {
        $this->askChat('Xe địa hình');
        $focus = $this->askChat('Xe thứ hai');
        $result = $this->askChat('Đổi mẫu khác dưới 16 triệu', true);
        $this->assertSame('tu_van', $result['che_do']);
        $this->assertNotContains($focus['san_pham'][0]['ma_san_pham'], array_column($result['san_pham'], 'ma_san_pham'));
        $this->assertLessThan(16000000, max(array_column($result['san_pham'], 'gia_ban')));
        $this->assertSame('dia-hinh', $this->state()['bo_loc']['danh_muc']);
        $this->assertSame(16000000, $this->state()['bo_loc']['gia_den']);
        $this->assertSame('hoi_lai', $this->askChat('Mẫu khác dưới 8')['che_do']);
        $this->assertSame(16000000, $this->state()['bo_loc']['gia_den']);
        Http::assertNothingSent();
    }
}
