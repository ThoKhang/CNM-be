<?php

namespace Tests\Feature;

use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmbeddingServiceTest extends TestCase
{
    private const URL = 'https://api.openai.com/v1/embeddings';

    private EmbeddingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->service = app(EmbeddingService::class);
    }

    private function configureFakeProvider(): void
    {
        config([
            'rag.enabled' => true,
            'rag.embed_provider' => 'openai',
            'rag.key' => 'test-key',
            'rag.embed_model' => 'text-embedding-3-small',
            'rag.dimensions' => 1536,
            'rag.max_input_chars' => 1000,
            'rag.embed_cap_ms' => 900,
            'rag.server_budget_ms' => 4500,
        ]);
    }

    private function payload(): array
    {
        return [
            'model' => 'text-embedding-3-small',
            'data' => [['index' => 0, 'embedding' => array_fill(0, 1536, 0.025)]],
        ];
    }

    public function test_test_environment_cannot_use_the_development_key_or_database(): void
    {
        Http::fake();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('shop_xe_dap_test', config('database.connections.mysql.database'));
        $this->assertSame('shop_test', config('database.connections.mysql.username'));
        $this->assertFalse(config('rag.enabled'));
        $this->assertEmpty(config('rag.key'));

        $this->artisan('rag:embed')->expectsOutput('RAG đang tắt.')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_it_sends_only_the_public_text_and_returns_a_float_list(): void
    {
        $this->configureFakeProvider();
        $payload = $this->payload();
        $payload['data'][0]['embedding'][0] = 1;
        Http::fake(function (Request $request, array $options) use ($payload) {
            $this->assertSame(self::URL, $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer test-key'));
            $this->assertEquals([
                'model' => 'text-embedding-3-small',
                'input' => 'Xe đạp đi học',
                'dimensions' => 1536,
                'encoding_format' => 'float',
            ], $request->data());
            $this->assertSame(0.9, $options['timeout']);
            $this->assertSame(0.45, $options['connect_timeout']);
            $this->assertFalse($options['allow_redirects']);

            return Http::response($payload);
        });

        $vector = $this->service->embed(" Xe đạp đi học\n");
        $this->assertCount(1536, $vector);
        $this->assertSame(1.0, $vector[0]);
        $this->assertSame(0.025, $vector[1535]);
        Http::assertSentCount(1);
    }

    public function test_command_does_not_print_the_key_or_vector(): void
    {
        $this->configureFakeProvider();
        Http::fake([self::URL => Http::response($this->payload())]);

        $this->artisan('rag:embed')
            ->expectsOutputToContain('text-embedding-3-small · 1536 chiều')
            ->doesntExpectOutputToContain('test-key')
            ->doesntExpectOutputToContain('0.025')
            ->assertSuccessful();

        Http::assertSentCount(1);
    }

    public static function invalidInputs(): array
    {
        return [
            'trống' => [" \t\n\u{00a0}"],
            'UTF-8 lỗi' => ["\xff"],
            'quá dài' => [str_repeat('đ', 1001)],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_it_rejects_invalid_input_without_a_request(string $text): void
    {
        $this->configureFakeProvider();
        Http::fake();
        $this->expectException(InvalidArgumentException::class);
        try {
            $this->service->embed($text);
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function invalidSettings(): array
    {
        return [
            'thiếu khóa' => ['rag.key', ' '],
            'thiếu model' => ['rag.embed_model', ''],
            'sai kích thước MySQL' => ['rag.dimensions', 128],
            'hết thời gian' => ['rag.embed_cap_ms', 0],
        ];
    }

    #[DataProvider('invalidSettings')]
    public function test_it_skips_the_request_on_invalid_configuration(string $key, mixed $value): void
    {
        $this->configureFakeProvider();
        config([$key => $value]);
        Http::fake();

        $this->artisan('rag:embed')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_it_reserves_time_to_finish_the_turn(): void
    {
        $this->configureFakeProvider();
        Http::fake();
        $this->expectException(EmbeddingException::class);
        try {
            $this->service->embed('Xe đạp', hrtime(true) + 400_000_000);
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function invalidVectors(): array
    {
        $invalid = array_fill(0, 1536, 0.5);
        $invalid[800] = '0.5';

        return [
            'thiếu' => [null],
            'sai chiều' => [[1, 2, 3]],
            'phần tử dạng chuỗi' => [$invalid],
            'toàn 0' => [array_fill(0, 1536, 0)],
            'tràn số' => [array_fill(0, 1536, 1.0e200)],
        ];
    }

    #[DataProvider('invalidVectors')]
    public function test_it_rejects_a_vector_that_cannot_be_used_for_cosine(mixed $vector): void
    {
        $this->configureFakeProvider();
        $payload = $this->payload();
        $payload['data'][0]['embedding'] = $vector;
        Http::fake([self::URL => Http::response($payload)]);

        $this->expectException(EmbeddingException::class);
        $this->service->embed('Xe đạp');
    }

    public function test_it_rejects_other_models_even_when_the_dimensions_match(): void
    {
        $this->configureFakeProvider();
        $payload = $this->payload();
        $payload['model'] = 'different';
        Http::fake([self::URL => Http::response($payload)]);

        $this->expectException(EmbeddingException::class);
        $this->service->embed('Xe đạp');
    }

    public function test_provider_errors_expose_only_the_status_and_are_not_retried(): void
    {
        $this->configureFakeProvider();
        Http::fake([self::URL => Http::response('provider-secret', 429)]);

        $this->artisan('rag:embed')
            ->expectsOutput('Dịch vụ embedding trả HTTP 429.')
            ->doesntExpectOutputToContain('provider-secret')
            ->assertFailed();
        Http::assertSentCount(1);
    }

    public function test_connection_errors_do_not_expose_private_details(): void
    {
        $this->configureFakeProvider();
        Http::fake([self::URL => Http::failedConnection('private hostname')]);

        $this->artisan('rag:embed')
            ->expectsOutputToContain('Không thể kết nối')
            ->doesntExpectOutputToContain('private hostname')
            ->assertFailed();
    }
}
