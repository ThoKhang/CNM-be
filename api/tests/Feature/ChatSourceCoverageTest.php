<?php

namespace Tests\Feature;

use App\Http\Resources\Chat\ChatMessageResource;
use App\Services\Chat\ChatMessageService;
use App\Services\Chat\ChatRoute;
use App\Services\Chat\ChatSessionService;
use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeChecklist;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ConversationTestCase;

final class ChatSourceCoverageTest extends ConversationTestCase
{
    /** Dùng đầu vào tự do. Dịch vụ không nhận slug, loại nguồn hoặc đáp án trong đề. */
    public function test_first_turn_sources_and_abstentions_across_all_three_locked_suites(): void
    {
        Http::fake();
        config(['rag.enabled' => false, 'rag.chat_enabled' => false]);
        foreach ((new KnowledgeChecklist)->recommendedCodes() as $code) {
            $this->publish($code);
        }

        $sessions = app(ChatSessionService::class);
        $messages = app(ChatMessageService::class);
        $hits = ['faq' => 0, 'hd' => 0, 'sp' => 0, 'co' => 0];
        $negative = 0;
        $missing = [];
        foreach (['31d', '31e', '32c'] as $suite) {
            foreach ((new BenchmarkSet(suite: $suite))->retrieval as $case) {
                $session = $sessions->create(auth()->user(), null);
                $message = $messages->store((string) $session->getKey(), (string) Str::uuid(), $case['question'], 0, auth()->user(), false, 0);
                $answer = (new ChatMessageResource($message))->resolve();
                $expected = $case['code'] ?? null;
                $id = $case['id'];
                $this->assertNotSame('gemini', $answer['kenh_tra_loi'], $id);
                if (! $expected) {
                    $negative++;
                    $this->assertEmpty($answer['nguon'], $id);
                    $this->assertEmpty($answer['san_pham'], $id);

                    continue;
                }
                if (! $answer['nguon']) {
                    $this->assertContains($answer['che_do'], ['hoi_lai', 'thieu_nguon'], $id);
                    $missing[] = $id;

                    continue;
                }

                $this->assertSame([$expected], array_column($answer['nguon'], 'ma_nguon'), $id);
                $this->assertSame('rag', $answer['kenh_tra_loi'], $id);
                $this->assertStringContainsString('[S1]', $answer['noi_dung'], $id);
                foreach ($case['thong_so'] ?? [] as $value) {
                    $this->assertStringContainsString($value, $answer['noi_dung'], $id);
                }
                if (isset($case['khung'])) {
                    $this->assertSame($case['khung'], $this->suggestedFrames($answer), $id);
                }
                $hits[Str::before($expected, '-')]++;
            }
        }

        // Giữ mức bao phủ từng nhóm. Cho phép tăng số câu có nguồn hợp lệ.
        $this->assertSame(58, $negative);
        $this->assertEmpty(array_diff($missing, ['R075']), implode(', ', $missing));
        foreach (['faq' => 25, 'hd' => 43, 'sp' => 34, 'co' => 31] as $group => $minimum) {
            $this->assertGreaterThanOrEqual($minimum, $hits[$group], $group.' · '.implode(', ', $missing));
        }
        Http::assertNothingSent();
    }

    public function test_every_reviewed_frame_at_each_boundary_and_half_a_centimetre_outside(): void
    {
        Http::fake();
        $charts = [];
        foreach ((new KnowledgeChecklist)->recommendedCodes() as $code) {
            if (str_starts_with($code, 'co-')) {
                $charts[] = $this->publish($code);
            }
        }
        $this->assertGreaterThanOrEqual(22, count($charts));
        $service = app(GroundedAnswer::class);
        foreach ($charts as $chart) {
            $name = $chart->publicMetadata()['ten_san_pham'];
            $rows = $chart->du_lieu_co['khoang'];
            $this->assertNotEmpty($rows, $name);
            foreach ($rows as $frame) {
                foreach ([$frame['tu'] - 0.5, $frame['tu'], $frame['den'], $frame['den'] + 0.5] as $height) {
                    $input = "$name cao $height cm đi khung {$frame['khung']} có vừa không?";
                    $expected = array_filter($rows, fn ($row) => $row['tu'] <= $height && $row['den'] >= $height);
                    $this->assertSame(ChatRoute::Knowledge, ChatRoute::select($input, true), $input);
                    $reply = $service->answer($input, explainFit: true)['reply'];
                    $this->assertSame([$chart->ma_nguon], array_column($reply['nguon'], 'ma_nguon'), $input);
                    $this->assertSame(array_column($expected, 'khung'), $this->suggestedFrames($reply), $input);
                }
            }
        }
        Http::assertNothingSent();
    }

    /** Chỉ đếm cỡ đề xuất có khoảng kèm theo, không đếm cỡ đang bị loại. */
    private function suggestedFrames(array $answer): array
    {
        preg_match_all('~\b(XXS|XS|S|M/L|ML|M|L|XL|XXL|\d{2}) \(\d+–\d+ cm\)~', $answer['noi_dung'], $frames);

        return $frames[1];
    }
}
