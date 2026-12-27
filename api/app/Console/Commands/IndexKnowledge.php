<?php

namespace App\Console\Commands;

use App\Jobs\IndexSourceVersion;
use App\Services\Rag\SourceImporter;
use App\Services\Rag\SourceLibrary;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class IndexKnowledge extends Command
{
    protected $signature = 'rag:index {--source= : Chỉ xử lý một mã nguồn}
        {--dry-run : Kiểm tra đầu vào, không ghi dữ liệu}
        {--queue : Giao việc cho hàng đợi rag-index}';

    protected $description = 'Tạo bản nháp từ tư liệu công khai và danh mục xe. Không tự duyệt.';

    public function handle(SourceLibrary $library, SourceImporter $importer): int
    {
        try {
            $codes = $this->option('source') === null ? $library->codes() : [$this->option('source')];
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $failed = $created = 0;
        foreach ($codes as $code) {
            try {
                if ($this->option('dry-run') || $this->option('queue')) {
                    $doc = $library->get($code);
                    if ($doc->expires !== null && $doc->expires <= now('UTC')->toDateTimeString()) {
                        throw new InvalidArgumentException('Nguồn đã hết hiệu lực.');
                    }
                    if ($this->option('dry-run')) {
                        $this->line("$code · ".count($doc->chunks).' đoạn');
                    } else {
                        IndexSourceVersion::dispatch($code);
                        $this->line("$code · đã giao cho rag-index");
                    }

                    continue;
                }
                $source = $importer->stage($code);
                $created += (int) $source->wasRecentlyCreated;
                $this->line("$code · #{$source->id} v{$source->phien_ban} · ".($source->wasRecentlyCreated ? 'nháp mới' : 'giữ nguyên'));
            } catch (InvalidArgumentException $e) {
                $failed++;
                $label = preg_match('/\A[a-z0-9-]{1,100}\z/', $code) ? $code : 'Mã không hợp lệ';
                $this->error($label.' · '.$e->getMessage());
            }
        }
        $this->info('Tổng '.count($codes)." nguồn · tạo trực tiếp $created bản nháp · lỗi $failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
