<?php

namespace App\Console\Commands;

use App\Services\Rag\EmbeddingBatch;
use App\Services\Rag\EmbeddingBudget;
use App\Services\Rag\EmbeddingException;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class RunEmbeddingBatch extends Command
{
    protected $signature = 'rag:embedding-batch
        {--scope=articles : articles (hướng dẫn và FAQ), huong_dan, faq, san_pham, bang_co hoặc all}
        {--limit= : Số đoạn tối đa trong một lô, từ 1 đến 10}
        {--live : Gửi một lô thật đến Gemini và lưu vector vào MySQL}
        {--pause : Chặn các lượt Gemini Embedding tiếp theo trên máy chủ này}
        {--resume : Mở lại sau khi đã kiểm tra, không gọi API hay xóa lịch sử hạn mức}
        {--json : Xuất báo cáo JSON}';

    protected $description = 'Xem trước, tạo hoặc tiếp tục tạo vector cho các đoạn đã duyệt. Mặc định chỉ đọc.';

    public function handle(EmbeddingBudget $budget): int
    {
        try {
            $pause = (bool) $this->option('pause');
            $resume = (bool) $this->option('resume');
            $live = (bool) $this->option('live');
            $limit = $this->option('limit');
            if ((int) $pause + (int) $resume + (int) $live > 1 || (($pause || $resume) && ($limit !== null || $this->input->hasParameterOption('--scope')))) {
                throw new InvalidArgumentException('Dùng riêng --pause hoặc --resume, không kèm --live, --limit hay --scope.');
            }
            if (($limit === null && $this->input->hasParameterOption('--limit')) || ! is_string($this->option('scope'))) {
                throw new InvalidArgumentException('Cần giá trị cho --limit và --scope khi dùng.');
            }
            if ($pause || $resume) {
                $budget->pause($pause);
                $state = $budget->status();
                $report = ['status' => $pause ? 'paused' : ($state['blocked_by'] ? 'blocked' : 'resumed'), 'budget' => $state];
            } else {
                $report = app(EmbeddingBatch::class)->run($this->option('scope'), $limit, $live);
            }
        } catch (InvalidArgumentException|EmbeddingException $error) {
            $report = ['status' => 'invalid', 'reason' => $error->getMessage()];
        } catch (Throwable) {
            $report = ['status' => 'invalid', 'reason' => 'Kiểm tra kết nối MySQL, migration, cache và kho nguồn.'];
        }

        if ($this->option('json')) {
            $this->output->writeln(json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
        } elseif (isset($report['reason'])) {
            $this->error($report['reason']);
        } else {
            $state = $report['budget'];
            $this->line("Gemini · {$report['status']} · {$state['used_minute']}/{$state['limit_minute']} lượt trong phút · {$state['used_day']}/{$state['limit_day']} lượt theo ngày · Đặt lại lúc {$state['reset_at_vn']}");
            if (isset($report['plan'])) {
                $this->line("Trước lô còn {$report['pending_before']} đoạn · Tối đa {$report['max_requests']} lượt · Đã tạo {$report['created']}");
                $counts = $report['inventory_before'];
                $this->line('Sẵn sàng '.($counts['san_sang'] ?? 0).' · Đang xử lý '.($counts['dang_xu_ly'] ?? 0).' · Không khớp phiếu '.($counts['khong_khop_phieu'] ?? 0));
                foreach ($report['plan'] as $item) {
                    $this->line("  {$item['code']} v{$item['version']} · đoạn {$item['part']} · {$item['state']}");
                }
            }
            if (isset($report['error'])) {
                $this->error('Dừng tại '.$report['error']['code'].' · '.($state['last_error'] ?? 'Kiểm tra lại nguồn và cấu hình.'));
            }
            if ($state['blocked_by']) {
                $this->warn("Tạm dừng · {$state['blocked_by']} · chờ ít nhất {$state['wait_seconds']} giây.");
                if ($state['paused']) {
                    $this->warn('Sau khi kiểm tra nguyên nhân và hết thời gian chờ, dùng --resume để mở lại.');
                }
            }
            if ($report['status'] === 'preview') {
                $this->info('Chỉ xem trước. Dùng --live khi đã kiểm tra nội dung và hạn mức.');
            }
        }

        return match ($report['status']) {
            'invalid' => self::INVALID,
            'interrupted', 'blocked', 'changed', 'waiting', 'busy' => self::FAILURE,
            default => self::SUCCESS,
        };
    }
}
