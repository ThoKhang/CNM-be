<?php

namespace App\Console\Commands;

use App\Services\Chat\Evaluation\EvidenceEvaluation;
use App\Services\Rag\KnowledgeFile;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class AssessEmbeddingEvidence extends Command
{
    protected $signature = 'rag:embedding-assess {--suite=4c4 : 4c4 hoặc 4c5} {--stdin : Nhận JSON đầy đủ qua đầu vào chuẩn}';

    protected $description = 'Đánh giá lại việc chọn nguồn trên báo cáo đã đo. Không gọi Gemini.';

    public function handle(EvidenceEvaluation $evaluation): int
    {
        try {
            if (! app()->environment(['testing', 'local']) || ! $this->option('stdin')) {
                throw new InvalidArgumentException('Chỉ dùng ở local hoặc testing cùng --stdin.');
            }
            $bytes = stream_get_contents(STDIN, KnowledgeFile::MAX_BYTES + 1);
            $record = KnowledgeFile::decode((string) $bytes, 'benchmark.json', false);
            $result = $evaluation->assess((string) $this->option('suite'), $record);
        } catch (Throwable $e) {
            $result = ['error' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'Không thể kiểm tra báo cáo, cấu hình và kho dữ liệu.'];
        }
        $this->output->writeln(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);

        return isset($result['error']) ? self::FAILURE : self::SUCCESS;
    }
}
