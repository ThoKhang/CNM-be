<?php

namespace App\Console\Commands;

use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeSearch;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class SearchKnowledge extends Command
{
    protected $signature = 'rag:search {question} {--preview : Thử bản mới nhất, gồm cả nháp}
        {--type= : faq, huong_dan, san_pham hoặc bang_co} {--product= : Slug sản phẩm}';

    protected $description = 'Xem các đoạn có căn cứ trong kho cục bộ, không gọi API AI.';

    public function handle(KnowledgeSearch $search, ProductCatalog $catalog): int
    {
        $slug = $this->option('product');
        $type = $this->option('type');
        $id = null;
        if ($slug !== null) {
            $id = $catalog->visible()->where('duong_dan_tinh', $slug)->value('ma_san_pham');
            if ($id === null) {
                $this->error('Không tìm thấy mẫu đang hiển thị.');

                return self::FAILURE;
            }
        }
        $preview = $this->option('preview');
        $this->info($preview ? 'XEM TRƯỚC · có thể gồm bản nháp' : 'CHỈ NGUỒN ĐÃ DUYỆT');
        try {
            $rows = $preview ? $search->preview($this->argument('question'), $type, $id)
                : $search->search($this->argument('question'), $type, $id);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        if (! $rows) {
            $this->warn('Chưa có nguồn phù hợp.');

            return self::SUCCESS;
        }
        foreach ($rows as $row) {
            $this->info("{$row['ma_nguon']} v{$row['phien_ban']} · đoạn #{$row['ma_doan']} · {$row['tieu_de']}");
            $this->line($row['noi_dung']);
            foreach ($row['thong_so_phu_hop'] ?? [] as $key => $value) {
                $this->line("Thông số đối chiếu · $key · $value");
            }
            if (isset($row['khung_hoi'])) {
                $frame = $row['khung_hoi'];
                $this->line(match ($row['ket_qua_khung_hoi']) {
                    'phu_hop' => "Khung $frame nằm trong khoảng chiều cao tham khảo.",
                    'ngoai_khoang' => "Khung $frame nằm ngoài khoảng chiều cao tham khảo.",
                    'khong_co_du_lieu' => "Chưa có dữ liệu về khung $frame trong bảng này.",
                });
            }
            if (isset($row['khoang_phu_hop'])) {
                $frames = array_column($row['khoang_phu_hop'], 'khung');
                $this->line(match (count($frames)) {
                    0 => 'Ngoài các khoảng đã kiểm chứng. Cần hỏi thêm nhân viên.',
                    1 => 'Khung tham khảo '.$frames[0].'. Kiểm tra đúng phiên bản, màu và tồn trước khi chọn.',
                    default => 'Nằm giữa các cỡ '.implode(', ', $frames).'. Hỏi thêm và thử xe trước khi chọn.',
                });
            }
            if ($reference = $row['metadata']['tai_lieu'] ?? null) {
                $this->line("Tài liệu hãng · {$reference['thi_truong']} · {$reference['nam_mau']} · {$reference['url']}");
            }
        }

        return self::SUCCESS;
    }
}
