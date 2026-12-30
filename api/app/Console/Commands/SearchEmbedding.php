<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\SemanticSearch;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

abstract class SearchEmbedding extends Command
{
    protected const OPTIONS = '{question? : Một câu thử công khai}
        {--live : Cho phép gửi tối đa một câu tới Gemini}
        {--json : Xuất kết quả có cấu trúc}';

    protected const HYBRID = false;

    public function handle(): int
    {
        try {
            $query = $this->argument('question');
            if ($query !== null) {
                $query = SemanticSearch::publicQuestion($query);
            }
            if (! $this->option('live')) {
                $budget = app(EmbeddingBudget::class)->status();
                $result = ['action' => 'preview', 'reason' => 'chua_goi_api', 'remaining_day' => $budget['remaining_day'],
                    'limit_day' => $budget['limit_day'], 'used_day' => $budget['used_day'],
                    'reset_at_vn' => $budget['reset_at_vn'], 'reset_at_utc' => $budget['reset_at_utc'],
                    'remaining_minute' => $budget['remaining_minute'], 'last_error' => $budget['last_error'],
                    'blocked_by' => $budget['blocked_by'], 'wait_seconds' => $budget['wait_seconds']];
            } elseif ($query === null || ! app()->environment(['local', 'testing'])) {
                $result = ['action' => 'invalid', 'reason' => 'can_cau_hoi_va_moi_truong_local'];
            } else {
                $start = hrtime(true);
                $service = app(SemanticSearch::class);
                $result = static::HYBRID ? $service->hybrid($query) : $service->search($query);
                $result['elapsed_ms'] = round((hrtime(true) - $start) / 1_000_000, 3);
            }
        } catch (InvalidArgumentException) {
            $result = ['action' => 'invalid', 'reason' => 'chi_dung_cau_hoi_cong_khai'];
        } catch (Throwable) {
            $result = ['action' => 'invalid', 'reason' => 'kiem_tra_cau_hinh_va_du_lieu'];
        }
        if ($this->option('json')) {
            $this->output->writeln(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
        } elseif ($result['action'] === 'preview') {
            $this->line('Chưa gọi Gemini. Còn '.$result['remaining_day'].' lượt nội bộ. Đặt lại lúc '.$result['reset_at_vn']);
            if ($result['blocked_by']) {
                $this->warn('Tạm dừng · '.$result['blocked_by'].' · '.$result['wait_seconds'].' giây.');
            }
        } else {
            $this->line(implode(' · ', array_filter([$result['action'], $result['method'] ?? null, $result['reason']])));
            if ($ref = $result['citation'] ?? null) {
                $this->line("{$ref['ma_nguon']} v{$ref['phien_ban']} · {$ref['tieu_de']}");
                $this->line($ref['noi_dung']);
                $this->line($ref['duong_dan']);
            }
        }

        return $result['action'] === 'invalid' ? self::INVALID : self::SUCCESS;
    }
}
