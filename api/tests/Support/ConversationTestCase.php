<?php

namespace Tests\Support;

use App\Models\NguonTriThuc;
use App\Models\User;
use App\Services\Rag\KnowledgeReview;
use App\Services\Rag\SourceImporter;
use Illuminate\Support\Str;

abstract class ConversationTestCase extends ShoppingTestCase
{
    protected const API = '/api/v1/chat/sessions';

    protected string $url;

    protected User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rag.chat_enabled' => true, 'chat.memory_minutes' => 30]);
        $this->reviewer = User::factory()->create(['vai_tro' => 'admin']);
        $this->actingAs(User::factory()->create()->refresh());
        $this->url = self::API.'/'.$this->postJson(self::API)->assertCreated()->json('data.ma_phien_chat');
    }

    protected function publish(string $code): NguonTriThuc
    {
        $draft = app(SourceImporter::class)->stage($code);

        return app(KnowledgeReview::class)->decide($this->reviewer, (string) $draft->id, $draft->dau_noi_dung, true);
    }

    protected function state(): array
    {
        return $this->getJson($this->url)->assertOk()->json('data');
    }

    protected function payload(string $input): array
    {
        $state = $this->state();

        return [
            'ma_yeu_cau' => (string) Str::uuid(), 'noi_dung' => $input,
            'phien_ban_bo_loc' => $state['phien_ban_bo_loc'], 'phien_ban_ngu_canh' => $state['phien_ban_ngu_canh'],
        ];
    }

    protected function askChat(string $input, bool $public = false): array
    {
        $payload = $this->payload($input);
        if ($public) {
            $payload['xac_nhan_cong_khai'] = true;
        }

        return $this->postJson($this->url.'/messages', $payload)->assertOk()
            ->assertJsonPath('data.phien_ban_ngu_canh', $payload['phien_ban_ngu_canh'] + 1)->json('data');
    }
}
