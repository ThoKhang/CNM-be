<?php

namespace App\Console\Commands;

use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceReferences;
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
                $label = isset($row['metadata']['goi_y_bien_soan'][$key]) ? 'Gợi ý của nhóm' : 'Thông số đối chiếu';
                $this->line("$label · $key · $value");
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
            $evidence = $row['metadata']['doi_chieu_ky_thuat'] ?? null;
            if ($evidence) {
                $this->line('Giới hạn tư vấn · '.$evidence['gioi_han']);
                $this->line("Đối chiếu ngày {$evidence['ngay_doi_chieu']} · Hết hạn {$evidence['het_hieu_luc']}");
            }
            $links = array_merge($evidence['tai_lieu'] ?? [], $row['metadata']['tham_khao'] ?? []);
            foreach (array_unique($links) as $link) {
                $this->line('Tham khảo của bài hướng dẫn · '.$link);
            }
            if ($reference = $row['metadata']['tai_lieu'] ?? null) {
                $this->line('Tài liệu hãng · '.SourceReferences::label($reference).' · '.$reference['url']);
                if (isset($reference['ma_hang'])) {
                    $this->line('Mã tham chiếu hãng · '.$reference['ma_hang']);
                }
                if (isset($reference['url_bo_sung'])) {
                    $this->line('Dữ liệu đối chiếu · '.$reference['url_bo_sung']);
                }
            }
        }

        return self::SUCCESS;
    }
}
