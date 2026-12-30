<?php

namespace Tests\Feature;

use App\Models\DoanTriThuc;
use App\Models\NguonTriThuc;
use App\Models\PhienChat;
use App\Models\TinNhanChat;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatSessionTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/chat/sessions';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function customer(array $fields = []): User
    {
        return User::factory()->create($fields)->refresh();
    }

    private function message(string $text = 'Xe nào phù hợp với người cao 1m70?'): array
    {
        return ['ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => $text];
    }

    private function createSession(): string
    {
        $response = $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('data.che_do', 'bot')
            ->assertJsonPath('data.chi_doc', false)
            ->assertJsonPath('data.phien_ban_bo_loc', 0)
            ->assertJsonMissingPath('data.ma_khach_vang_lai')
            ->assertJsonMissingPath('data.ma_nguoi_dung');
        $this->assertIsString($response->json('data.ma_phien_chat'));

        return $response->json('data.ma_phien_chat');
    }

    public function test_account_can_create_write_and_reload_without_ai(): void
    {
        $this->actingAs($user = $this->customer());
        $id = $this->createSession();
        $input = $this->message();
        $url = self::URL."/$id/messages";
        $message = $this->postJson($url, $input)->assertCreated()
            ->assertJsonPath('data.ma_phien_chat', $id)
            ->assertJsonPath('data.ma_yeu_cau', $input['ma_yeu_cau'])
            ->assertJsonPath('data.nguoi_gui', 'nguoi_dung')
            ->assertJsonPath('data.trang_thai', 'da_luu')->json('data');
        $this->assertIsString($message['ma_tin_nhan']);
        $this->assertDatabaseHas('phien_chat', ['ma_phien_chat' => $id, 'ma_nguoi_dung' => $user->getKey(), 'ma_khach_vang_lai' => null]);
        $this->getJson(self::URL."/$id")->assertOk()->assertJsonPath('data.tieu_de_phien', $input['noi_dung']);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0', $message);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.ma_phien_chat', $id);
        Http::assertNothingSent();
    }

    public function test_guests_are_bound_to_the_server_session_and_login_does_not_import_guest_history(): void
    {
        $name = config('session.cookie');
        $this->withCredentials();
        $response = $this->postJson(self::URL)->assertCreated()->assertCookie($name);
        $cookie = $response->getCookie($name)->getValue();
        $id = $response->json('data.ma_phien_chat');
        $url = self::URL."/$id/messages";
        $this->withCookie($name, $cookie)->postJson($url, $this->message())->assertCreated();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::URL)->assertJsonPath('meta.total', 1);
        $this->assertNotSame($cookie, PhienChat::findOrFail($id)->ma_khach_vang_lai);

        $this->withCookie($name, Str::random(40))->getJson(self::URL)->assertJsonPath('meta.total', 0);
        $this->getJson($url)->assertNotFound();
        $this->postJson($url, $this->message())->assertNotFound();
        $this->withCookie($name, $cookie)->actingAs($this->customer());
        $this->getJson(self::URL)->assertJsonPath('meta.total', 0);
        $this->getJson($url)->assertNotFound();
    }

    public function test_guest_memory_cannot_be_cleared_from_a_different_cookie_or_after_login(): void
    {
        $name = config('session.cookie');
        $created = $this->withCredentials()->postJson(self::URL)->assertCreated();
        $cookie = $created->getCookie($name)->getValue();
        $url = self::URL.'/'.$created->json('data.ma_phien_chat');
        $versions = ['phien_ban_bo_loc' => 0, 'phien_ban_ngu_canh' => 0];
        $this->withCookie($name, $cookie)->postJson("$url/messages", $this->message('Đi học dưới 8 triệu') + $versions)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.bo_loc.gia_den', 8000000);
        $current = ['phien_ban_bo_loc' => 1, 'phien_ban_ngu_canh' => 1];
        $this->withCookie($name, Str::random(40))->deleteJson("$url/memory", $current)->assertNotFound();
        $this->withCookie($name, $cookie)->actingAs($this->customer())->deleteJson("$url/memory", $current)->assertNotFound();
        $this->assertSame(8000000, PhienChat::sole()->bo_loc['gia_den']);
    }

    public function test_other_account_cannot_read_or_write_even_when_it_knows_the_session_id(): void
    {
        $this->actingAs($this->customer());
        $id = $this->createSession();
        $url = self::URL."/$id";
        $this->actingAs($this->customer());
        $this->getJson(self::URL)->assertJsonPath('meta.total', 0);
        foreach ([$url, "$url/messages", self::URL.'/9999999999'] as $path) {
            $this->getJson($path)->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY');
        }
        $this->postJson("$url/messages", $this->message())->assertNotFound();
        $this->assertSame(0, TinNhanChat::where('ma_phien_chat', $id)->count());
    }

    public function test_cannot_spoof_owner_role_or_server_fields(): void
    {
        $this->actingAs($this->customer());
        foreach (['ma_nguoi_dung', 'ma_khach_vang_lai', 'che_do', 'ma_admin_phu_trach', 'bo_loc'] as $key) {
            $this->postJson(self::URL, [$key => '123'])->assertUnprocessable()->assertJsonPath('code', 'DU_LIEU_KHONG_HOP_LE');
        }
        $id = $this->createSession();
        foreach (['nguoi_gui', 'trang_thai', 'ma_admin_gui', 'ma_phien_chat', 'role'] as $key) {
            $this->postJson(self::URL."/$id/messages", $this->message() + [$key => 'bot'])->assertUnprocessable();
        }
        $this->assertSame(0, PhienChat::findOrFail($id)->messages()->count());
    }

    public function test_replay_is_scoped_to_session_and_different_content_conflicts(): void
    {
        $this->actingAs($this->customer());
        $id = $this->createSession();
        $url = self::URL."/$id/messages";
        $input = $this->message("  Gợi ý xe\r\nđịa hình  ");
        $first = $this->postJson($url, $input)->assertCreated()->json('data');
        $input['noi_dung'] = "Gợi ý xe\nđịa hình";
        $this->postJson($url, $input)->assertOk()->assertJsonPath('data', $first);
        $input['noi_dung'] = 'Nội dung đã thay đổi';
        $this->postJson($url, $input)->assertConflict()->assertJsonPath('code', 'TRUNG_MA_KHAC_NOI_DUNG');
        $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0', $first);
        $other = $this->createSession();
        $this->postJson(self::URL."/$other/messages", $input)->assertCreated();
    }

    public function test_unique_index_guards_messages_per_sender_even_outside_service(): void
    {
        $this->actingAs($this->customer());
        $session = PhienChat::findOrFail($this->createSession());
        $input = $this->message();
        $session->messages()->create($input + ['nguoi_gui' => 'nguoi_dung']);
        $session->messages()->create($input + ['nguoi_gui' => 'bot']);
        $this->expectException(UniqueConstraintViolationException::class);
        $session->messages()->create($input + ['nguoi_gui' => 'nguoi_dung']);
    }

    public function test_session_pages_and_message_cursor_are_stable_when_times_match(): void
    {
        $this->freezeTime();
        $this->actingAs($this->customer());
        $old = $this->createSession();
        $id = $this->postJson(self::URL, ['tieu_de_phien' => 'Đi học'])->assertCreated()->json('data.ma_phien_chat');
        $this->getJson(self::URL.'?page=2&per_page=1')->assertJsonPath('data.0.ma_phien_chat', $old)
            ->assertJsonPath('meta.last_page', 2);
        $url = self::URL."/$id/messages";
        foreach (['Một', 'Hai', 'Ba'] as $text) {
            $this->postJson($url, $this->message($text))->assertCreated();
        }
        $this->getJson(self::URL."/$id")->assertJsonPath('data.tieu_de_phien', 'Đi học');
        $first = $this->getJson($url.'?per_page=2&after_id=0')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('data.0.noi_dung', 'Một')->assertJsonPath('data.1.noi_dung', 'Hai');
        $cursor = $first->json('data.1.ma_tin_nhan');
        $first->assertJsonPath('meta.after_id', $cursor);
        $last = $this->getJson($url.'?after_id='.$cursor)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.noi_dung', 'Ba')->assertJsonPath('meta.has_more', false)->json('meta.after_id');
        $this->getJson($url.'?after_id='.$last)->assertJsonCount(0, 'data')->assertJsonPath('meta.after_id', $last);
    }

    public function test_expired_or_closed_sessions_keep_history_but_reject_new_messages(): void
    {
        $this->actingAs($this->customer());
        foreach ([['che_do' => 'da_dong'], ['het_han' => now()->subMinute()]] as $state) {
            $id = $this->createSession();
            $url = self::URL."/$id/messages";
            $input = $this->message();
            $this->postJson($url, $input)->assertCreated();
            PhienChat::whereKey($id)->update($state);
            $this->getJson(self::URL."/$id")->assertJsonPath('data.chi_doc', true);
            $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
            $this->postJson($url, $input)->assertOk();
            $this->postJson($url, $this->message())->assertConflict()->assertJsonPath('code', 'PHIEN_CHI_DOC');
        }
    }

    public function test_input_and_page_limits(): void
    {
        $this->actingAs($this->customer());
        $this->postJson(self::URL, ['tieu_de_phien' => str_repeat('x', 201)])->assertUnprocessable();
        $this->getJson(self::URL.'?per_page=51')->assertUnprocessable();
        $this->getJson(self::URL.'?page=0')->assertUnprocessable();
        $id = $this->createSession();
        $url = self::URL."/$id/messages";
        foreach (['-1', 'abc', '1.5'] as $cursor) {
            $this->getJson($url.'?after_id='.$cursor)->assertUnprocessable();
        }
        foreach ([[], ['ma_yeu_cau' => 'abc', 'noi_dung' => 'Xe'], $this->message('   '), $this->message(str_repeat('Đ', 1001))] as $invalid) {
            $this->postJson($url, $invalid)->assertUnprocessable()->assertJsonStructure(['message', 'errors', 'code', 'request_id']);
        }
        $this->postJson($url, $this->message(str_repeat('Đ', 1000)))->assertCreated();
    }

    public function test_admin_and_locked_accounts_cannot_use_the_customer_channel(): void
    {
        $this->actingAs($this->customer(['vai_tro' => 'admin']))->postJson(self::URL)->assertForbidden();
        $this->actingAs($this->customer(['trang_thai_hoat_dong' => false]))->postJson(self::URL)->assertForbidden();
        $this->assertGuest();
    }

    public function test_writes_are_throttled_separately_from_reads(): void
    {
        $this->actingAs($this->customer());
        $id = $this->createSession();
        $url = self::URL."/$id/messages";
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($url, $this->message())->assertCreated();
        }
        $this->postJson($url, $this->message(), ['Origin' => config('cors.allowed_origins.0')])->assertTooManyRequests()
            ->assertHeader('Retry-After')->assertHeader('Access-Control-Expose-Headers', 'Retry-After')
            ->assertJsonPath('code', 'QUA_NHIEU_YEU_CAU');
        $this->getJson($url)->assertOk()->assertJsonCount(10, 'data');
    }

    public function test_bearer_token_does_not_silently_create_a_guest_session(): void
    {
        $this->withToken('unused-test-token')->postJson(self::URL)->assertUnauthorized();
    }

    public function test_only_current_approved_sources_are_available_for_future_retrieval(): void
    {
        $reviewer = $this->customer(['vai_tro' => 'admin']);
        $source = NguonTriThuc::forceCreate([
            'ma_nguon' => 'faq-'.Str::uuid(),
            'phien_ban' => 1,
            'loai' => 'faq',
            'tieu_de' => 'Giờ mở cửa',
            'duong_dan' => '/faq',
            'dau_noi_dung' => 'demo',
        ]);
        $chunk = DoanTriThuc::forceCreate([
            'nguon_id' => $source->id,
            'thu_tu' => 1,
            'noi_dung' => 'Cửa hàng mở lúc 8 giờ.',
            'van_ban_tim' => 'cua hang mo luc 8 gio',
            'mo_hinh' => 'mock',
            'vec' => array_fill(0, 1536, 0.025),
        ]);
        $this->assertFalse(NguonTriThuc::published()->whereKey($source->id)->exists());
        $source->forceFill([
            'cong_khai' => true,
            'dang_dung' => true,
            'nguoi_duyet' => $reviewer->getKey(),
            'ngay_duyet' => now()->subMinute(),
        ])->save();
        $published = NguonTriThuc::published()->findOrFail($source->id);
        $this->assertTrue($published->chunks()->sole()->is($chunk));
        $this->assertTrue($chunk->source->is($published));
        $this->assertArrayNotHasKey('vec', $chunk->toArray());
        $source->het_hieu_luc = now()->subSecond();
        $source->save();
        $this->assertFalse(NguonTriThuc::published()->whereKey($source->id)->exists());
    }
}
