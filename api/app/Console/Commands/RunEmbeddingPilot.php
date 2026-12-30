<?php

namespace App\Console\Commands;

use App\Services\Chat\Evaluation\EmbeddingPilot;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class RunEmbeddingPilot extends Command
{
    protected $signature = 'rag:embedding-pilot
        {--live : Gọi Gemini cho bộ đề công khai 4C.2, lưu vector tài liệu vào MySQL}
        {--from= : Bắt đầu từ mã câu đã chọn, ví dụ P19}
        {--json : Xuất kết quả có cấu trúc}';

    protected $description = 'Đánh giá embedding trên 8 bài hướng dẫn. Mặc định chỉ kiểm tra và dự toán số lượt gọi.';

    public function handle(): int
    {
        $live = (bool) $this->option('live');
        $lock = null;
        try {
            if ($live) {
                // 36 lượt ở trần một lượt/phút cần hơn 35 phút, kể cả khi Gemini phản hồi ngay.
                $rpm = EmbeddingBudget::limit(config('rag.embedding_rpm'), 600, 'RAG_EMBED_RPM');
                $lock = Cache::lock('rag:embedding-pilot:4c2', 600 + 36 * (int) ceil(60 / $rpm));
                if (! $lock->get()) {
                    return $this->failedReport('Đã có một lượt thử 4C.2 đang chạy.');
                }
            }
            try {
                $from = $this->option('from');
                if ($from === null && $this->input->hasParameterOption('--from')) {
                    return $this->failedReport('Cần mã câu khi dùng --from.');
                }
                $report = app(EmbeddingPilot::class)->run($live, $from);
            } finally {
                $lock?->release();
            }
        } catch (InvalidArgumentException|EmbeddingException $error) {
            return $this->failedReport($error->getMessage());
        } catch (Throwable) {
            return $this->failedReport('Không thể hoàn tất 4C.2. Kiểm tra MySQL, cache và cấu hình kho tri thức.');
        }

        if ($this->option('json')) {
            $this->writeJson($report);
        } else {
            $this->line("4C.2 · {$report['status']} · {$report['missing_vectors']} bài thiếu vector · {$report['question_count']} câu");
            $this->line("Số lượt thử {$report['attempts']} / tối đa {$report['max_requests']}");
            if (! $live) {
                if ($report['budget_before']['blocked_by'] || $report['max_requests'] > $report['budget_before']['remaining_day']) {
                    $this->warn('Kiểm tra ngân sách bằng rag:embedding-batch --json trước khi chạy.');
                }
                $this->info('Chưa gọi API. Dùng --live khi đã kiểm tra hạn mức và nội dung đề.');
            } else {
                $scores = $report['summary'];
                foreach (['gemini', 'local_cosine'] as $name) {
                    $this->line("$name · Top 1 {$scores[$name]['hit1']}/{$scores['positive']} · Top 3 {$scores[$name]['hit3']}/{$scores['positive']}");
                }
                $this->line('P95 embedding câu hỏi (ms) '.($scores['query_embedding_ms']['p95'] ?? '—'));
                if (isset($report['error'])) {
                    $error = $report['error'];
                    if (isset($error['blocked_by'])) {
                        $this->warn('Bộ đếm nội bộ đã chặn lượt tiếp theo · '.$error['blocked_by']);
                    }
                    $this->error("Dừng tại {$error['step']} · HTTP ".($error['http_status'] ?? '—').' · Chờ theo máy chủ (giây) '.($error['retry_after_seconds'] ?? '—'));
                }
            }
        }

        return in_array($report['status'], ['complete', 'preview'], true) ? self::SUCCESS : self::FAILURE;
    }

    private function failedReport(string $message): int
    {
        if ($this->option('json')) {
            $this->writeJson(['status' => 'invalid', 'reason' => $message]);
        } else {
            $this->error($message);
        }

        return self::INVALID;
    }

    private function writeJson(array $data): void
    {
        $this->output->writeln(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);
    }
}
