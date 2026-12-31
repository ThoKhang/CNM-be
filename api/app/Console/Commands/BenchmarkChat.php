<?php

namespace App\Console\Commands;

use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\Chat\Evaluation\ChatBenchmark;
use App\Services\Rag\KnowledgeFile;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class BenchmarkChat extends Command
{
    protected $signature = 'chat:benchmark
        {--suite= : Chọn 31d (mặc định), 31d-v1 (danh mục trước #49), 31e hoặc 32c}
        {--preview : Đo cả bản nháp mới nhất đủ điều kiện đọc}
        {--stdin : Đọc một bộ JSON riêng từ đầu vào chuẩn, ẩn nguồn và thẻ thực tế}
        {--check : Chỉ kiểm tra cấu trúc, dấu bộ đề và câu trùng}
        {--json : Xuất báo cáo JSON}';

    protected $description = 'Đo truy hồi và tư vấn trên bộ đã chọn, không tạo phiên hoặc công bố nguồn.';

    public function handle(ChatBenchmark $benchmark): int
    {
        $private = $this->option('stdin');
        $stage = 'input';
        try {
            $suite = $this->option('suite');
            if ($private && $suite !== null) {
                throw new \InvalidArgumentException('Không dùng đồng thời --suite và --stdin.');
            }
            $suite ??= '31d';
            $input = $private ? file_get_contents('php://stdin', length: KnowledgeFile::MAX_BYTES + 1) : null;
            if ($input === false) {
                throw new \InvalidArgumentException('Không đọc được dữ liệu.');
            }
            $set = new BenchmarkSet($input, $suite);
            $report = [
                'dataset' => $private ? 'stdin' : $suite,
                'sha256' => $set->fingerprint,
                'questions' => count($set->retrieval), 'scenarios' => count($set->advice),
                'turns' => array_sum(array_map('count', array_column($set->advice, 'turns'))),
            ];
            if ($this->option('check')) {
                $this->writeReport($report + ['status' => 'valid']);

                return self::SUCCESS;
            }
            $stage = 'run';
            $report += $benchmark->run($set, $this->option('preview'));
            if ($private) {
                $report['results'] = array_map(fn ($row) => array_intersect_key($row, array_flip(['id', 'turn', 'errors', 'ms'])), $report['results']);
            }
            $this->writeReport($report + ['status' => $report['errors'] ? 'failed' : 'passed']);

            return $report['errors'] ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $e) {
            // Tránh in câu riêng qua thông báo SQL, ngoại lệ của bộ kiểm tra hoặc stack trace.
            $reason = $private ? ($stage === 'input' ? 'Kiểm tra JSON, mã ca, đáp án và câu trùng.' : 'Kiểm tra cơ sở dữ liệu và tính ổn định của bộ đo.') : $e->getMessage();
            $this->writeReport(['status' => 'invalid', 'stage' => $stage, 'message' => $reason]);

            return self::INVALID;
        }
    }

    private function writeReport(array $report): void
    {
        if ($this->option('json')) {
            $this->output->writeln(json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);

            return;
        }
        if ($report['status'] === 'invalid') {
            $this->error($report['message']);

            return;
        }
        $this->line("{$report['dataset']} · SHA-256 {$report['sha256']}");
        $this->line("Đề hợp lệ · {$report['questions']} câu truy hồi · {$report['scenarios']} kịch bản · {$report['turns']} lượt");
        if ($report['status'] === 'valid') {
            return;
        }
        $this->line("{$report['scope']} · {$report['sources']} nguồn · {$report['products']} sản phẩm · {$report['variants']} SKU");
        $r = $report['retrieval'];
        $a = $report['advice'];
        if ($r['total']) {
            $this->line("Truy hồi {$r['passed']}/{$r['total']} · Nguồn sẵn sàng {$r['available']}/{$r['positives']} · Hit@1 {$r['hit1']}/{$r['positives']} · Hit@4 {$r['hit4']}/{$r['positives']} · MRR@4 {$r['mrr4']}");
            foreach ($r['groups'] + $r['checks'] as $label => $group) {
                $this->line("  $label · {$group['passed']}/{$group['total']}");
            }
        }
        if ($a['total']) {
            $this->line("Tư vấn {$a['passed']}/{$a['total']} · Lượt {$a['turns']['passed']}/{$a['turns']['total']} · Nhiều lượt {$a['multi_turn']['passed']}/{$a['multi_turn']['total']}");
        }
        foreach (['Truy hồi' => $r, 'Tư vấn' => $a['turns']] as $label => $metrics) {
            if ($metrics['timed']) {
                $this->line("$label · p50 {$metrics['p50_ms']} ms · p95 {$metrics['p95_ms']} ms");
            }
        }
        foreach ($report['results'] as $row) {
            if ($row['errors']) {
                $this->line($row['id'].(isset($row['turn']) ? '.'.$row['turn'] : '').' · '.implode(', ', $row['errors']));
            }
        }
    }
}
