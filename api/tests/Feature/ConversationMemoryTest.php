<?php

namespace Tests\Feature;

use App\Models\PhienChat;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Chat\ConversationMemoryService;
use App\Services\Chat\ShoppingFilters;
use App\Services\Chat\ShoppingNeeds;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ShoppingTestCase;

final class ConversationMemoryTest extends ShoppingTestCase
{
    private const BASE = '/api/v1/chat/sessions';

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        config(['chat.memory_minutes' => 30, 'rag.chat_enabled' => false]);
        $this->actingAs(User::factory()->create()->refresh());
        $this->url = $this->openChat();
    }

    private function openChat(): string
    {
        return self::BASE.'/'.$this->postJson(self::BASE)->assertCreated()->json('data.ma_phien_chat');
    }

    private function versions(int $filter, int $context): array
    {
        return ['phien_ban_bo_loc' => $filter, 'phien_ban_ngu_canh' => $context];
    }

    private function payload(string $text, int $filter = 0, int $context = 0): array
    {
        return ['noi_dung' => $text, 'ma_yeu_cau' => (string) Str::uuid()] + $this->versions($filter, $context);
    }

    private function turn(string $text, int $filter, int $context, bool $public = false): array
    {
        $data = $this->payload($text, $filter, $context);
        if ($public) {
            $data['xac_nhan_cong_khai'] = true;
        }

        return $this->postJson($this->url.'/messages', $data)->assertOk()
            ->assertJsonPath('data.phien_ban_ngu_canh', $context + 1)->json('data');
    }

    private function state(): array
    {
        $response = $this->getJson($this->url)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        return $response->json('data');
    }

    public function test_local_turns_merge_update_and_remove_criteria_without_sending_history(): void
    {
        config(['rag.chat_enabled' => true]);
        $this->turn('Mua xe đi học dưới 10 triệu', 0, 0, true);
        $this->turn('Mình cao 1m72', 1, 1, true);
        $this->turn('Ưu tiên màu đen', 2, 2, true);
        $this->turn('Cuối tuần còn đi phượt', 3, 3, true);
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_hoc', 'di_tour'], 'gia_den' => 10000000,
            'gom_gia_den' => false, 'chieu_cao_cm' => 172, 'uu_tien_mau_sac' => 'Đen'], $this->state()['bo_loc']);
        $this->turn('Đổi sang đi làm', 4, 4, true);
        $this->turn('Xóa bộ lọc màu', 5, 5, true);
        $this->turn('Cao 168 cm', 6, 6, true);
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_lam'], 'gia_den' => 10000000,
            'gom_gia_den' => false, 'chieu_cao_cm' => 168], $this->state()['bo_loc']);
        $this->turn('Bắt đầu lại', 7, 7, true);
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertNull($this->state()['ngu_canh_het_han']);
        Http::assertNothingSent();
    }

    public function test_partial_price_revisions_preserve_other_bound_and_refuse_deltas_and_conflicts(): void
    {
        $this->turn('Đi học từ 6 đến dưới 10 triệu', 0, 0);
        $this->turn('Đổi giá tối thiểu thành 7 triệu', 1, 1);
        $this->assertFalse($this->state()['bo_loc']['gom_gia_den']);
        $this->turn('Nâng trần lên 12 triệu', 2, 2);
        $before = $this->state()['bo_loc'];
        $this->assertSame(7000000, $before['gia_tu']);
        $this->assertSame(12000000, $before['gia_den']);
        $this->assertTrue($before['gom_gia_den']);
        foreach (['Tăng thêm 2 triệu', 'Hạ trần xuống 6 triệu', 'không phải 9 triệu', '1m60 hoặc 1m75', 'tăng 2tr'] as $i => $question) {
            $this->assertSame('hoi_lai', $this->turn($question, 3, 3 + $i)['che_do'], $question);
            $this->assertSame($before, $this->state()['bo_loc']);
        }
        $this->turn('Bỏ giá tối thiểu', 3, 8);
        $this->assertArrayNotHasKey('gia_tu', $this->state()['bo_loc']);
        $this->assertSame(12000000, $this->state()['bo_loc']['gia_den']);
    }

    public function test_preference_exclusions_and_change_of_product_group_or_rider(): void
    {
        $this->turn('Đi làm dưới 10tr, cao 170 cm, ưu tiên Giant', 0, 0);
        $this->turn('Không lấy Trek, không thích màu đỏ', 1, 1);
        $this->assertSame(['giant'], $this->state()['bo_loc']['uu_tien_thuong_hieu']);
        $this->assertSame(['trek'], $this->state()['bo_loc']['loai_tru_thuong_hieu']);
        $this->turn('Thích màu đỏ, không lấy màu đen', 2, 2);
        $this->assertSame(['Đen'], $this->state()['bo_loc']['loai_tru_mau_sac']);
        $this->turn('Bơm tay', 3, 3);
        $this->assertEquals(['nhom' => 'phu-kien', 'danh_muc' => 'bom-xe', 'loai_bom' => 'Bơm tay',
            'gia_den' => 10000000, 'gom_gia_den' => false, 'uu_tien_mau_sac' => 'Đỏ', 'loai_tru_mau_sac' => ['Đen']], $this->state()['bo_loc']);
        $this->turn('Mua xe cho em trai cao 160 cm đi học', 4, 4);
        $this->assertEquals(['nhom' => 'xe-dap', 'chieu_cao_cm' => 160, 'muc_dich' => ['di_hoc']], $this->state()['bo_loc']);
        $this->turn('Mua cho người khác', 5, 5);
        $this->assertSame([], $this->state()['bo_loc']);
    }

    public function test_summary_is_minimal_and_positions_stay_stable_after_a_variant_is_hidden(): void
    {
        $answer = $this->turn('Đi học dưới 10 triệu', 0, 0);
        $saved = PhienChat::sole()->ngu_canh;
        $this->assertEquals(['chu_de' => 'tu_van', 'ma_tin' => $answer['ma_tin_nhan']], $saved);
        $this->assertNull($this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->assertCount(3, $this->state()['ngu_canh']['goi_y_gan_nhat']);
        ProductVariant::where('ma_sku', 'DH01-DEN-M-275')->update(['trang_thai_ban' => false]);
        $shown = $this->state()['ngu_canh']['goi_y_gan_nhat'];
        $this->assertSame([2, 3], array_column($shown, 'vi_tri'));
        $this->assertSame(['vi_tri' => 2, 'ma_san_pham' => $answer['san_pham'][1]['ma_san_pham'],
            'ma_bien_the' => $answer['san_pham'][1]['ma_bien_the']], $shown[0]);
        $this->getJson(self::BASE)->assertOk()->assertJsonMissingPath('data.0.ngu_canh');
        $this->assertArrayNotHasKey('ma_tin', $this->state()['ngu_canh']);
    }

    public function test_sku_focus_and_two_tabs_with_same_filter_revision(): void
    {
        $this->turn('Đi học dưới 10 triệu', 0, 0);
        $original = $this->state()['bo_loc'];
        $answer = $this->turn('SKU GES3-A-S', 1, 1);
        $this->assertSame('sku', $answer['che_do']);
        $this->assertSame($original, $this->state()['bo_loc']);
        $this->assertSame($answer['san_pham'][0]['ma_san_pham'], $this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->postJson($this->url.'/messages', $this->payload('rẻ hơn xe thứ hai', 1, 1))
            ->assertConflict()->assertJsonPath('code', 'PHIEN_BAN_NGU_CANH_CU');
        $this->deleteJson($this->url.'/memory', $this->versions(1, 1))->assertConflict();
        $this->deleteJson($this->url.'/memory', $this->versions(0, 2))->assertConflict();
        $this->assertSame(4, PhienChat::sole()->messages()->count());
        $this->assertSame(2, $this->state()['phien_ban_ngu_canh']);
    }

    public function test_reset_is_versioned_and_replay_does_not_restore_or_use_old_history(): void
    {
        $payload = $this->payload('Giant Escape 3 đi học dưới 10 triệu');
        $message = $this->postJson($this->url.'/messages', $payload)->assertOk()->json('data');
        $this->assertSame($message['san_pham'][0]['ma_san_pham'], $this->state()['ngu_canh']['ma_san_pham_quan_tam']);
        $this->deleteJson($this->url.'/memory', $this->versions(1, 1))->assertOk()->assertJsonPath('data.phien_ban_bo_loc', 2)
            ->assertJsonPath('data.phien_ban_ngu_canh', 2)->assertJsonPath('data.ngu_canh.chu_de', null);
        $this->postJson($this->url.'/messages', $payload)->assertOk()->assertJsonPath('data.ma_tin_nhan', $message['ma_tin_nhan']);
        $this->assertSame(2, PhienChat::sole()->messages()->count());
        $this->assertSame([], $this->state()['bo_loc']);
        $this->assertSame('hoi_lai', $this->turn('Rẻ hơn xe đầu tiên', 2, 2)['che_do']);
        $this->assertNull(PhienChat::sole()->ngu_canh);
        $this->assertNull(PhienChat::sole()->ngu_canh_het_han);
    }

    public function test_negated_resets_and_only_explicit_removal_affect_the_selected_criterion(): void
    {
        $this->turn('Đi học, cao 170 cm, màu đen', 0, 0);
        $before = $this->state()['bo_loc'];
        $this->turn('Đừng xóa bộ lọc', 1, 1);
        $this->turn('Xe này đến từ đâu?', 1, 2);
        $this->assertSame($before, $this->state()['bo_loc']);
        $this->turn('Quên chiều cao', 1, 3);
        $this->assertArrayNotHasKey('chieu_cao_cm', $this->state()['bo_loc']);
        $this->turn('Bỏ màu đen', 2, 4);
        $this->assertSame(['Đen'], $this->state()['bo_loc']['loai_tru_mau_sac']);
        $this->assertArrayNotHasKey('mau_sac', $this->state()['bo_loc']);
        $this->turn('Bỏ bộ lọc', 3, 5);
        $this->assertSame([], $this->state()['bo_loc']);
    }

    public function test_only_new_advice_extends_ttl_and_reading_or_replaying_does_not(): void
    {
        config(['chat.memory_minutes' => 5]);
        $payload = $this->payload('Đi học dưới 10 triệu');
        $this->postJson($this->url.'/messages', $payload)->assertOk();
        $this->assertSame(now()->addMinutes(5)->toISOString(), $this->state()['ngu_canh_het_han']);
        $this->travel(4)->minutes();
        $this->postJson($this->url.'/messages', $payload)->assertOk();
        $this->assertSame(now()->addMinute()->toISOString(), $this->state()['ngu_canh_het_han']);
        $this->turn('Thích màu đen', 1, 1);
        $this->assertSame(now()->addMinutes(5)->toISOString(), $this->state()['ngu_canh_het_han']);
        $this->travel(2)->minutes();
        $this->assertSame(0, app(ConversationMemoryService::class)->prune());
        $this->assertSame('Đen', $this->state()['bo_loc']['uu_tien_mau_sac']);
    }

    public function test_expiry_is_immediate_even_without_scheduler_and_projected_version_is_usable(): void
    {
        $this->turn('Đi học dưới 10 triệu', 0, 0);
        $deadline = $this->state()['ngu_canh_het_han'];
        $this->travel(29)->minutes();
        $this->assertSame($deadline, $this->state()['ngu_canh_het_han']);
        $this->travel(1)->minute();
        $expired = $this->state();
        $this->assertSame([], $expired['bo_loc']);
        $this->assertNull($expired['ngu_canh_het_han']);
        $this->assertSame(2, $expired['phien_ban_ngu_canh']);
        $this->assertNotNull(PhienChat::sole()->bo_loc);
        $this->postJson($this->url.'/messages', $this->payload('rẻ hơn xe thứ hai', 1, 1))->assertConflict();
        $this->turn('Màu trắng', 2, 2);
        $this->assertSame(['mau_sac' => 'Trắng'], $this->state()['bo_loc']);
        $this->assertSame(3, $this->state()['phien_ban_bo_loc']);
        $this->assertSame(4, PhienChat::sole()->messages()->count());
    }

    public function test_expired_cleanup_preserves_history_timestamps_and_newer_sessions(): void
    {
        $this->turn('Đi học dưới 10 triệu', 0, 0);
        $old = PhienChat::sole();
        $this->travel(25)->minutes();
        $this->url = $this->openChat();
        $this->turn('Xe đi làm', 0, 0);
        $this->travel(6)->minutes();
        $this->artisan('chat:forget-expired')->assertSuccessful();
        $this->assertSame(0, app(ConversationMemoryService::class)->prune());
        $clean = $old->fresh();
        $this->assertNull($clean->bo_loc);
        $this->assertNull($clean->ngu_canh);
        $this->assertSame(2, $clean->phien_ban_ngu_canh);
        $this->assertSame($old->getRawOriginal('ngay_cap_nhat'), $clean->getRawOriginal('ngay_cap_nhat'));
        $this->assertSame(2, $clean->messages()->count());
        $this->assertSame(['di_lam'], $this->state()['bo_loc']['muc_dich']);
    }

    public function test_session_deadline_caps_memory_and_closure_prevents_access_and_writes(): void
    {
        $chat = PhienChat::sole();
        $chat->het_han = now()->addMinutes(2);
        $chat->save();
        $this->turn('Xe đi học', 0, 0);
        $this->assertSame($chat->het_han->toISOString(), $this->state()['ngu_canh_het_han']);
        $chat->che_do = 'da_dong';
        $chat->save();
        $this->assertSame([], $this->state()['bo_loc']);
        $this->deleteJson($this->url.'/memory', $this->versions(2, 2))->assertConflict();
        $this->assertSame(1, app(ConversationMemoryService::class)->prune());
        $this->assertSame(2, $chat->messages()->count());
    }

    public function test_another_account_or_session_cannot_reuse_pointer_or_clear_memory(): void
    {
        $this->turn('Xe đi học dưới 10 triệu', 0, 0);
        $chat = PhienChat::sole();
        $first = $this->url;
        $this->actingAs(User::factory()->create()->refresh());
        $this->getJson($first)->assertNotFound();
        $this->deleteJson($first.'/memory', $this->versions(1, 1))->assertNotFound();
        $this->url = $this->openChat();
        $this->assertSame([], $this->state()['bo_loc']);
        $this->turn('Đi làm', 0, 0);
        $other = PhienChat::orderByDesc('ma_phien_chat')->first();
        $other->ngu_canh = $chat->ngu_canh;
        $other->save();
        $this->assertSame([], $this->state()['ngu_canh']['goi_y_gan_nhat']);
        $this->assertSame('hoi_lai', $this->turn('Rẻ hơn chiếc thứ hai', 1, 1)['che_do']);
        $this->assertSame(1, $chat->fresh()->phien_ban_ngu_canh);
    }

    public function test_client_cannot_inject_memory_or_omit_required_versions(): void
    {
        foreach (['bo_loc', 'ma_tin', 'ngu_canh', 'ngu_canh_het_han'] as $key) {
            $this->postJson($this->url.'/messages', [$key => ['ma_tin' => '1']] + $this->payload('Đi học'))->assertUnprocessable();
        }
        $this->postJson($this->url.'/messages', array_diff_key($this->payload('Đi học'), ['phien_ban_bo_loc' => 1]))->assertUnprocessable();
        $this->postJson($this->url.'/messages', ['phien_ban_ngu_canh' => true] + $this->payload('Đi học'))->assertUnprocessable();
        $this->deleteJson($this->url.'/memory', [])->assertUnprocessable();
        $this->deleteJson($this->url.'/memory?phien_ban_bo_loc=0', $this->versions(0, 0))->assertUnprocessable();
        $this->assertSame(0, PhienChat::sole()->messages()->count());
    }

    public function test_plain_or_sensitive_turns_never_renew_measurements_or_price_reference(): void
    {
        $this->turn('Đi học dưới 10 triệu', 0, 0);
        $before = $this->state();
        $this->travel(10)->minutes();
        $this->postJson($this->url.'/messages', ['noi_dung' => 'màu trắng', 'ma_yeu_cau' => (string) Str::uuid()])->assertCreated();
        $this->assertNull(PhienChat::sole()->ngu_canh);
        $this->turn('Mã đơn hàng của tôi', 1, 2);
        $this->turn('OTP 123456, cao 160 cm', 1, 3);
        $this->turn('Liên hệ me@example.org để mua cho người khác', 1, 4);
        $after = $this->state();
        $this->assertSame($before['bo_loc'], $after['bo_loc']);
        $this->assertSame($before['ngu_canh_het_han'], $after['ngu_canh_het_han']);
        $this->assertSame([], $after['ngu_canh']['goi_y_gan_nhat']);
        Http::assertNothingSent();
    }

    public function test_unexpected_persisted_fields_are_never_exposed_or_applied(): void
    {
        $chat = PhienChat::sole();
        $chat->bo_loc = ['gia_den' => 123, 'dia_chi' => 'khong-duoc-tra'];
        $chat->ngu_canh_het_han = now()->addMinute();
        $chat->save();
        $this->assertSame([], $this->state()['bo_loc']);
        $this->turn('Màu trắng', 1, 1);
        $this->assertSame(['mau_sac' => 'Trắng'], $chat->fresh()->bo_loc);
    }

    public function test_independent_matrix_of_120_updates_only_replaces_the_requested_field(): void
    {
        $needs = app(ShoppingNeeds::class);
        $count = 0;
        foreach (['di_hoc', 'di_lam', 'the_thao', 'di_tour', 'duong_mon'] as $purpose) {
            foreach ([6000000, 9000000, 15000000] as $price) {
                foreach ([165, 178] as $height) {
                    $prior = ['nhom' => 'xe-dap', 'muc_dich' => [$purpose], 'chieu_cao_cm' => $height,
                        'gia_den' => $price, 'gom_gia_den' => false, 'uu_tien_mau_sac' => 'Đen'];
                    foreach (['Cao 171 cm' => ['chieu_cao_cm' => 171], 'Dưới 8 triệu' => ['gia_den' => 8000000],
                        'Ưu tiên màu trắng' => ['uu_tien_mau_sac' => 'Trắng'], 'Chỉ đi học' => ['muc_dich' => ['di_hoc']]] as $input => $changed) {
                        $actual = $needs->parse($input, $prior);
                        $this->assertTrue(ShoppingFilters::valid($actual));
                        $this->assertEquals($changed + $prior, $actual, $input);
                        $count++;
                    }
                }
            }
        }
        $this->assertSame(120, $count);
        Http::assertNothingSent();
    }
}
