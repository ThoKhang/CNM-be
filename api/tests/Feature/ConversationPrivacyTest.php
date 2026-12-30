<?php

namespace Tests\Feature;

use App\Models\PhienChat;
use App\Models\TinNhanChat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDOException;
use Tests\Support\ConversationTestCase;

final class ConversationPrivacyTest extends ConversationTestCase
{
    public function test_failed_pair_is_rolled_back_and_only_an_opaque_diagnostic_reaches_the_log(): void
    {
        $this->askChat('Đi học cao 170 cm dưới 10 triệu');
        $state = $this->state();
        $marker = 'private-'.Str::random(16);
        $payload = $this->payload('Chiếc thứ hai');
        $logged = [];
        Log::listen(function (MessageLogged $record) use (&$logged) {
            $logged[] = [$record->message, $record->context];
        });
        // Lỗi ghi tin thứ hai sau khi đã thêm tin của khách.
        TinNhanChat::creating(function (TinNhanChat $message) use ($marker) {
            if ($message->nguoi_gui === 'bot') {
                throw new QueryException('mysql', 'insert into tin_nhan_chat values (?)', [$marker], new PDOException($marker));
            }
        });
        config(['app.debug' => true]);
        $failure = $this->postJson($this->url.'/messages', $payload)->assertStatus(500)->assertJsonPath('code', 'LOI_HE_THONG');
        $this->assertStringNotContainsString($marker, $failure->getContent());
        $this->assertSame($state, $this->state());
        $this->assertSame(2, PhienChat::sole()->messages()->count());
        $this->assertStringNotContainsString($marker, print_r($logged, true));
        $this->assertSame([['chat.request_failed', [
            'request_id' => $failure->json('request_id'), 'exception_type' => QueryException::class,
        ]]], $logged);
        $this->assertTrue(Str::isUuid($failure->json('request_id')));
        Http::assertNothingSent();
    }

    public function test_private_responses_are_never_cacheable_including_early_denials_and_errors(): void
    {
        $owner = auth()->user();
        $this->askChat('Đi học cao 170 cm dưới 10 triệu');
        $payload = $this->payload('Chiếc thứ hai');
        $responses = [
            $this->getJson(self::API)->assertOk(),
            $this->getJson($this->url)->assertOk(),
            $this->getJson($this->url.'/messages')->assertOk(),
            $this->postJson($this->url.'/messages', $payload)->assertOk(),
            $this->postJson($this->url.'/messages', [])->assertUnprocessable(),
            $this->postJson($this->url.'/messages', ['ma_yeu_cau' => (string) Str::uuid()] + $payload)->assertConflict(),
        ];
        $this->actingAs(User::factory()->create()->refresh());
        $responses[] = $this->getJson($this->url)->assertNotFound();
        $responses[] = $this->getJson($this->url.'/messages')->assertNotFound();
        $responses[] = $this->postJson($this->url.'/messages', $payload)->assertNotFound();
        $responses[] = $this->deleteJson($this->url.'/memory', [
            'phien_ban_bo_loc' => 1, 'phien_ban_ngu_canh' => 2,
        ])->assertNotFound();
        $this->actingAs($this->reviewer);
        $denied = $this->getJson($this->url)->assertForbidden();
        $responses[] = $denied->assertHeader('X-Request-Id', $denied->json('request_id'));
        $this->actingAs($owner);
        $responses[] = $this->withToken('not-a-chat-session')->getJson($this->url)->assertUnauthorized();
        foreach ($responses as $response) {
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'), 'HTTP '.$response->status());
            if ($response->status() >= 400) {
                $response->assertJsonMissingPath('data')->assertJsonMissingPath('exception');
            }
        }
        $this->assertSame(4, PhienChat::sole()->messages()->count());
        Http::assertNothingSent();
    }
}
