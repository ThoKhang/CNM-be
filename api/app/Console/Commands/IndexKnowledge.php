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
        {--catalog : Chỉ đồng bộ sản phẩm đang hiển thị và bảng cỡ tương ứng}
        {--redraft : Tạo phiên bản nháp mới cho một nguồn đã thu hồi, yêu cầu --source}
        {--dry-run : Kiểm tra đầu vào, không ghi dữ liệu}
        {--queue : Giao việc cho hàng đợi rag-index}';

    protected $description = 'Tạo bản nháp từ tư liệu công khai và danh mục xe. Không tự duyệt.';

    public function handle(SourceLibrary $library, SourceImporter $importer): int
    {
        if ($this->option('catalog') && $this->option('source') !== null) {
            $this->error('Chọn --catalog hoặc --source.');

            return self::FAILURE;
        }
        if ($this->option('redraft') && (! $this->option('source') || $this->option('queue') || $this->option('dry-run'))) {
            $this->error('Chỉ dùng --redraft với --source, không kết hợp hàng đợi hoặc chạy thử.');

            return self::FAILURE;
        }
        $failed = $created = $upgraded = 0;
        try {
            $codes = $this->option('source') === null ? $library->codes($this->option('catalog')) : [$this->option('source')];
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            if (! $this->option('catalog')) {
                return self::FAILURE;
            }
            // Lỗi biên tập FAQ không được làm gián đoạn nhập mô tả xe từ cơ sở dữ liệu.
            $failed++;
            $codes = $library->productCodes();
        }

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
                $source = $importer->stage($code, $this->option('redraft'));
                $created += (int) $source->wasRecentlyCreated;
                $upgraded += (int) $source->wasChanged('metadata');
                $status = $source->wasRecentlyCreated ? 'nháp mới' : ($source->wasChanged('metadata') ? 'bổ sung metadata' : 'giữ nguyên');
                $this->line("$code · #{$source->id} v{$source->phien_ban} · $status");
            } catch (InvalidArgumentException $e) {
                $failed++;
                $label = preg_match('/\A[a-z0-9-]{1,100}\z/', $code) ? $code : 'Mã không hợp lệ';
                $this->error($label.' · '.$e->getMessage());
            }
        }
        $this->info('Tổng '.count($codes)." nguồn · tạo trực tiếp $created bản nháp · bổ sung metadata $upgraded · lỗi $failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
