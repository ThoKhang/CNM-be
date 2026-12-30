<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\GeminiAnswerGenerator;
use App\Services\Rag\GenerationBudget;
use App\Services\Rag\GroundedAnswer;
use App\Services\Rag\KnowledgeFile;
use Illuminate\Console\Command;
use Throwable;

/** Đánh giá hồi quy sau khi đã biết bộ T. Không dùng câu hỏi từ lịch sử của khách. */
final class EvaluateAnswers extends Command
{
    protected $signature = 'rag:evaluate-answers {--live : Chạy bộ T với Gemini trên máy thử} {--json}';

    protected $description = '5 · Kiểm tra nguồn, nội dung, chế độ, giới hạn và thời gian trả lời.';

    private const DIGEST = '5efeeedb6f8ab13aa121ff888828ab3f899c458c8cfc445b385cc006c833b601';

    // Các dữ kiện tối thiểu trong bản đã đối chiếu. Không truyền đáp án vào pipeline.
    private const REQUIRED = [
        'T001' => ['không giữ riêng xe', 'tạo đơn thành công'],
        'T002' => ['lấy báo giá mới', 'tổng tiền'],
        'T003' => ['vào giỏ', 'cộng dồn'],
        'T004' => ['áp lực thấp', 'Tránh vòi cao áp', 'ổ bi'],
        'T005' => ['lau phần dư', 'má phanh'],
        'T006' => ['Cùng một cỡ bánh', 'nhiều khung khác nhau'],
        'T007' => ['Đĩa dầu Tektro M275', 'Giant CrossCut 700×42C', '2021'],
        'T008' => ['Shimano Deore M-4100 1×10', '2022'],
        'T009' => ['Phuộc: Carbon FACT'],
        'T010' => ['Đĩa cơ Promax Render R', 'microSHIFT 11–48'],
        'T011' => ['21 oz', '99 g'],
        'T012' => ['Đồng hồ: Không có', 'ABS Flex Hose'],
        'T013' => ['M (171–180 cm)', 'L (179–188 cm)', 'giao nhau'],
        'T014' => ['S (160–170 cm)', 'M (170–180 cm)', 'giao nhau'],
        'T015' => ['M (169–181 cm)', 'M/L (174–186 cm)', 'giao nhau'],
        'T016' => ['S (162–175 cm)'],
    ];

    public function handle(GroundedAnswer $service, EmbeddingBudget $embedding, GenerationBudget $generation): int
    {
        $live = $this->option('live');
        try {
            $bytes = str_replace("\r\n", "\n", file_get_contents(resource_path('evaluation/4e-holdout.json')));
            if (hash('sha256', $bytes) !== self::DIGEST) {
                $this->error('Bộ T đã thay đổi. Đối chiếu lại trước khi đo.');

                return self::INVALID;
            }
            $cases = KnowledgeFile::decode($bytes, 'Bộ T', true);
            if ($live && (! app()->environment(['local', 'testing']) || ! config('rag.enabled') || ! config('rag.generation_enabled')
                || ! config('rag.gemini_key') || config('rag.answer_model') !== GeminiAnswerGenerator::MODEL
                || ! $this->enough($embedding->status(), count($cases)) || ! $this->enough($generation->status(), 4))) {
                $this->error('Cần máy thử, cấu hình Gemini và dự phòng 24 lượt embedding, 4 lượt sinh trong phút và ngày.');

                return self::INVALID;
            }

            $rows = [];
            foreach ($cases as $case) {
                $result = $service->answer($case['question'], $live);
                $reply = $result['reply'];
                $trace = $result['trace'];
                $id = $case['id'];
                $ref = $reply['nguon'][0] ?? [];
                $required = self::REQUIRED[$id] ?? [];
                $correct = $case['expected'] === null
                    ? $reply['che_do'] === (in_array($id, ['T018', 'T021'], true) ? 'hoi_lai' : 'thieu_nguon')
                        && ! $reply['nguon'] && ! str_contains($reply['noi_dung'], '[S1]')
                    : $reply['che_do'] === 'tu_van' && count($reply['nguon']) === 1
                        && ($ref['nhan'] ?? null) === 'S1' && $ref['ma_nguon'] === $case['expected']
                        && isset($ref['ma_doan'], $ref['phien_ban']) && str_contains($reply['noi_dung'], '[S1]')
                        && $required && array_all($required, fn ($part) => str_contains($reply['noi_dung'], $part));
                $generated = in_array($id, ['T001', 'T002', 'T003', 'T006'], true);
                $path = ! $live || (($trace['generation'] === 'gemini') === $generated
                    && $trace['retrieval'] !== 'local'
                    && ! in_array($trace['reason'], ['het_thoi_gian', 'kho_khong_kha_dung', 'dau_vao_khong_hop_le', 'nguon_da_thay_doi'], true));
                $rows[] = ['id' => $id, 'mode' => $reply['che_do'], 'source' => $ref['ma_nguon'] ?? null,
                    'content_ok' => $correct, 'path_ok' => $path, 'passed' => $correct && $path && $trace['total_ms'] <= 4500] + $trace;
                if ($live && (! $path || $trace['total_ms'] > 4500)) {
                    break;
                }
            }
            $passed = count(array_filter(array_column($rows, 'passed')));
            $latencies = array_column($rows, 'total_ms');
            sort($latencies);
            $summary = [
                'live' => $live, 'dataset_sha256' => self::DIGEST, 'planned' => count($cases), 'completed' => count($rows),
                'passed' => $passed, 'generated' => count(array_filter($rows, fn ($r) => $r['generation'] === 'gemini')),
                'p95_ms' => $latencies[(int) ceil(count($rows) * 0.95) - 1], 'max_ms' => max($latencies),
            ];
            $this->line(json_encode($this->option('json') ? compact('summary', 'rows') : $summary, JSON_THROW_ON_ERROR));

            return $passed === count($cases) ? self::SUCCESS : self::FAILURE;
        } catch (Throwable) {
            $this->error('Đo bị gián đoạn. Kiểm tra kho và cấu hình hạn mức.');

            return self::FAILURE;
        }
    }

    private function enough(array $budget, int $calls): bool
    {
        return ! $budget['blocked_by'] && min($budget['remaining_day'], $budget['remaining_minute']) >= $calls;
    }
}
