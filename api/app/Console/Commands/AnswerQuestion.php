<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\GenerationBudget;
use App\Services\Rag\GroundedAnswer;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class AnswerQuestion extends Command
{
    protected $signature = 'rag:answer {question? : Câu hỏi công khai, bỏ trống để xem hạn mức}
        {--live : Cho phép tối đa một lượt embedding và một lượt sinh}
        {--pause : Tạm dừng sinh câu trả lời}
        {--resume : Gỡ tạm dừng khi đã kiểm tra}
        {--json : Xuất JSON}';

    protected $description = '5 · Tư vấn có nguồn. Mặc định chỉ dùng dữ liệu tại máy.';

    public function handle(GenerationBudget $budget, EmbeddingBudget $embeddings, GroundedAnswer $service): int
    {
        $question = $this->argument('question');
        $live = $this->option('live');
        $pause = $this->option('pause');
        $resume = $this->option('resume');
        if (($live && (! $question || ! app()->environment(['local', 'testing'])))
            || (($pause || $resume) && ($pause === $resume || $question !== null))) {
            $this->error('Kiểm tra tham số. Chỉ dùng --live với một câu công khai ở local hoặc testing.');

            return self::INVALID;
        }
        try {
            if ($pause || $resume) {
                $budget->pause($pause);
            }
            if ($question !== null) {
                $result = $service->answer($question, $live);
            } else {
                $result = [
                    'enabled' => config('rag.enabled') && config('rag.generation_enabled'),
                    'chat_enabled' => (bool) config('rag.chat_enabled'),
                    'gemini_key_configured' => filled(config('rag.gemini_key')),
                    'embedding_provider' => config('rag.embed_provider'),
                    'embedding_model' => config('rag.gemini_model'),
                    'model' => config('rag.answer_model'),
                    'generation' => $budget->status(), 'embedding' => $embeddings->status(),
                ];
            }
            if (! $this->option('json') && isset($result['reply'])) {
                $reply = $result['reply'];
                $trace = $result['trace'];
                $this->line(implode(' · ', [$reply['che_do'], $trace['retrieval'], $trace['generation'], $trace['reason'], $trace['total_ms'].' ms']));
                $this->output->writeln($reply['noi_dung'], OutputInterface::OUTPUT_RAW);
                foreach ($reply['nguon'] as $ref) {
                    $this->output->writeln("[S1] {$ref['tieu_de']} · {$ref['ma_nguon']} v{$ref['phien_ban']} · {$ref['duong_dan']}", OutputInterface::OUTPUT_RAW);
                }
            } else {
                $this->output->writeln(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                    | ($this->option('json') ? 0 : JSON_PRETTY_PRINT)), OutputInterface::OUTPUT_RAW);
            }

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Không thể chạy kiểm tra. Xem lại cấu hình và dữ liệu RAG.');

            return self::FAILURE;
        }
    }
}
