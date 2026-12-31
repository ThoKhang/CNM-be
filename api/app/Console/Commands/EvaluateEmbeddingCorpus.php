<?php

namespace App\Console\Commands;

use App\Services\Chat\Evaluation\EmbeddingEvaluation;
use App\Services\Rag\EmbeddingException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class EvaluateEmbeddingCorpus extends Command
{
    protected $signature = 'rag:embedding-evaluate
        {--live : Gọi Gemini cho câu hỏi thử đã khóa, tối đa 150 câu}
        {--suite=4c4 : Bộ 4c4 (E001–E150) / 4c5 (V001–V150) / 8a (F001–F010)}
        {--from= : Mã câu đầu tiên, mặc định từ đầu bộ}
        {--limit=150 : Số câu tối đa}
        {--json : Ghi kết quả có cấu trúc}';

    protected $description = '4C.4 / 4C.5 · Kiểm tra toàn bộ vector đã duyệt. Mặc định chỉ đọc, không gửi câu hỏi.';

    public function handle(): int
    {
        $live = (bool) $this->option('live');
        try {
            $suite = $this->option('suite');
            $from = $this->option('from') ?? match ($suite) {
                '4c5' => 'V001', '8a' => 'F001', default => 'E001',
            };
            $limit = $this->option('limit');
            if (! is_string($from) || ! is_string($limit) || ! is_string($suite)) {
                throw new InvalidArgumentException('Cần giá trị hợp lệ cho --from và --limit.');
            }
            $run = static fn () => app(EmbeddingEvaluation::class)->run($live, $from, $limit, $suite);
            $report = $live ? Cache::lock('rag:embedding-evaluate:4c4', 10800)->get($run) : $run();
            if ($report === false) {
                throw new InvalidArgumentException('Bộ kiểm thử đang được chạy bởi tiến trình khác.');
            }
        } catch (InvalidArgumentException|EmbeddingException $e) {
            $report = ['status' => 'invalid', 'reason' => $e->getMessage()];
        } catch (Throwable) {
            $report = ['status' => 'invalid', 'reason' => 'Kiểm tra migration, cấu hình Gemini và dữ liệu kho.'];
        }
        if ($this->option('json')) {
            $this->output->writeln(json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);
        } elseif (isset($report['reason'])) {
            $this->error($report['reason']);
        } else {
            $audit = $report['audit'];
            $this->line("{$suite} · {$report['status']} · {$audit['ready']}/{$audit['expected']} vector hợp lệ");
            foreach ($audit['issues'] as $code => $reason) {
                $this->warn("$code · $reason");
            }
            $this->line("{$report['first_case']}–{$report['last_case']} · Đã thử {$report['attempts']} · Tối đa {$report['max_requests']} lượt");
            if (isset($report['summary'])) {
                $scores = $report['summary'];
                foreach (['gemini', 'local_cosine'] as $name) {
                    $this->line("$name · Top 1 {$scores[$name]['hit1']}/{$scores['positive']} · Top 3 {$scores[$name]['hit3']}/{$scores['positive']}");
                }
                if (isset($report['error'])) {
                    $this->error('Dừng tại '.$report['error']['step'].' · Kiểm tra ngân sách và --json trước khi tiếp tục.');
                }
            } else {
                $this->info('Chưa gọi API. Kiểm tra phạm vi và ngân sách trước khi dùng --live.');
            }
        }

        return match ($report['status']) {
            'invalid' => self::INVALID,
            'incomplete_corpus', 'interrupted' => self::FAILURE,
            default => self::SUCCESS,
        };
    }
}
