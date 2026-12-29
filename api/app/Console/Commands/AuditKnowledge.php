<?php

namespace App\Console\Commands;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeCode;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\SourceLibrary;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class AuditKnowledge extends Command
{
    protected $signature = 'rag:audit {--json : Xuất báo cáo máy đọc được}
        {--strict : Báo lỗi nếu chưa đủ điều kiện công khai toàn bộ danh sách}';

    protected $description = 'Đối chiếu nguồn, bản nháp và tài liệu hãng. Chỉ đọc, không duyệt hay ghi dữ liệu.';

    public function handle(SourceLibrary $library, KnowledgeReader $reader, ProductCatalog $catalog): int
    {
        $stats = [
            'dau_vao' => 0, 'da_luu' => 0, 'cong_khai_hop_le' => 0, 'minh_hoa' => 0,
            'cho_doi_chieu' => 0, 'da_doi_chieu' => 0, 'bang_co' => 0, 'thieu_bang_co' => 0,
            'bang_co_da_doi_chieu' => 0, 'bang_co_thieu_khung' => 0, 'ngoai_danh_sach' => 0,
            'ban_nhap' => 0, 'da_thu_hoi' => 0, 'ban_moi_nhat_cong_khai' => 0,
            'faq' => 0, 'huong_dan' => 0, 'huong_dan_co_tham_khao' => 0,
        ];
        $errors = $warnings = $rows = $seen = $live = $charts = $bikes = [];
        try {
            $codes = $library->codes();
            $references = $library->referenceCodes();
        } catch (InvalidArgumentException $e) {
            return $this->report($stats, [], [$e->getMessage()], []);
        }
        $stats['dau_vao'] = count($codes);
        $saved = NguonTriThuc::query()->groupBy('ma_nguon')->selectRaw('ma_nguon, MAX(dang_dung) AS active')
            ->pluck('active', 'ma_nguon')->all();
        $stats['da_luu'] = count($saved);
        foreach (array_diff($references, $codes) as $code) {
            $errors[] = "$code · Tham chiếu không có nguồn đang hiển thị.";
        }
        foreach (array_diff(array_keys($saved), $codes) as $code) {
            $stats['ngoai_danh_sach']++;
            if ($saved[$code]) {
                $warnings[] = "$code · Mã ngoài danh sách vẫn đang bật. Kiểm tra bản công khai và thu hồi nếu cần.";
            }
        }
        NguonTriThuc::published()->with('chunks')->chunkById(25, function ($sources) use ($reader, &$live, &$warnings) {
            $confirmed = $reader->confirmed($sources)->keyBy('id');
            foreach ($sources as $source) {
                if ($confirmed->has($source->id)) {
                    $live[$source->ma_nguon] = $source->phien_ban;
                } else {
                    $warnings[] = "{$source->ma_nguon} · Bản từng duyệt đã bị bộ đọc loại, cần rà soát.";
                }
            }
        });
        $stats['cong_khai_hop_le'] = count($live);

        // Cây xe đạp áp dụng cả cho mẫu chưa nhập cỡ. Xét thêm khung thật nếu danh mục gốc đã đổi slug.
        $bicycleIds = $catalog->candidateVariants(['danh_muc' => ['xe-dap']])->distinct()->pluck('ma_san_pham')->flip();
        $frames = $catalog->candidateVariants([])->where('kich_thuoc_khung', '<>', 'khong_ap_dung')->distinct()
            ->get(['ma_san_pham', 'kich_thuoc_khung'])->groupBy('ma_san_pham');
        foreach ($codes as $code) {
            $row = ['ma_nguon' => $code, 'trang_thai' => 'loi', 'phien_ban_cong_khai' => $live[$code] ?? null];
            try {
                $document = $library->get($code);
                $meta = $document->metadata;
                $row['dau_tu_lieu'] = $meta['dau_tu_lieu'] ?? null;
                $row['nguon_goc'] = $meta['nguon_goc'];
                $row['xac_minh'] = $meta['xac_minh'] ?? null;
                if ($meta['tai_lieu'] ?? null) {
                    $row['tai_lieu'] = $meta['tai_lieu'];
                }
                if ($document->expires !== null && $document->expires <= now('UTC')->toDateTimeString()) {
                    throw new InvalidArgumentException('Nguồn đã hết hạn.');
                }
                if ($document->type === 'san_pham') {
                    $stats[$meta['xac_minh']]++;
                    if (! $meta['thong_so']) {
                        $warnings[] = "$code · Chưa có thông số trong danh sách cho phép.";
                    }
                    if ($meta['nguon_goc'] !== 'minh_hoa' && ($bicycleIds->has($document->productId) || $frames->has($document->productId))) {
                        $row['ma_bang_co'] = KnowledgeCode::chart($meta['slug']);
                        $bikes[$code] = [
                            'chart' => $row['ma_bang_co'],
                            'frames' => $frames->get($document->productId)?->pluck('kich_thuoc_khung')->all() ?? [],
                        ];
                        $row['khung_dang_ban'] = $bikes[$code]['frames'];
                    }
                }
                if ($document->type === 'bang_co') {
                    $row['khoang_cm'] = $document->sizes;
                    $stats['bang_co']++;
                    if ($meta['tai_lieu']) {
                        $stats['bang_co_da_doi_chieu']++;
                        $charts[$code] = array_column($document->sizes, 'khung');
                    } else {
                        $warnings[] = "$code · Chưa có tài liệu hãng, không được công bố.";
                    }
                }
                $signature = $document->type.':'.LocalIndex::normalize($document->title);
                if (isset($seen[$signature])) {
                    $warnings[] = "$code · Trùng tên với {$seen[$signature]}, kiểm tra đúng mẫu và đời.";
                }
                $seen[$signature] = $code;
                if (in_array($document->type, ['faq', 'huong_dan'], true)) {
                    $stats[$document->type]++;
                    if (isset($meta['tham_khao'])) {
                        $stats['huong_dan_co_tham_khao']++;
                        $row['tham_khao'] = $meta['tham_khao'];
                    }
                    $body = 'body:'.LocalIndex::normalize(implode(' ', array_column($document->chunks, 'noi_dung')));
                    if (isset($seen[$body])) {
                        $warnings[] = "$code · Trùng nội dung với {$seen[$body]}.";
                    }
                    $seen[$body] = $code;
                }

                $latest = NguonTriThuc::where('ma_nguon', $code)->latest('phien_ban')->with('chunks')->first();
                $row['phien_ban'] = $latest?->phien_ban;
                $row['trang_thai'] = match (true) {
                    ! $latest => 'thieu',
                    $document->canUpgrade($latest) => 'can_nang_cap',
                    ! $document->matches($latest) => 'lech',
                    $latest->dang_dung && ($live[$code] ?? null) === $latest->phien_ban => 'da_duyet',
                    $latest->dang_dung => 'khong_kha_dung',
                    $latest->ngay_duyet !== null => 'da_thu_hoi',
                    default => 'ban_nhap',
                };
                if (in_array($row['trang_thai'], ['ban_nhap', 'da_thu_hoi'], true)) {
                    $stats[$row['trang_thai']]++;
                } elseif ($row['trang_thai'] === 'da_duyet') {
                    $stats['ban_moi_nhat_cong_khai']++;
                } elseif ($row['trang_thai'] === 'khong_kha_dung') {
                    $errors[] = "$code · Bản đang bật không qua được kiểm tra công khai.";
                } else {
                    $errors[] = "$code · {$row['trang_thai']} · Kiểm tra rồi chạy rag:index --source=$code.";
                }
            } catch (InvalidArgumentException $e) {
                $errors[] = "$code · ".$e->getMessage();
                try {
                    // Hiển thị dấu hiện tại để biên tập viên có thể đối chiếu lại sau khi sửa thông số.
                    $row['dau_tu_lieu'] = $library->get($code, forEvidence: true)->metadata['dau_tu_lieu'] ?? null;
                } catch (InvalidArgumentException) {
                    // Dữ liệu gốc cũng không hợp lệ. Không tạo dấu thay thế.
                }
            }
            $rows[] = $row;
        }

        foreach ($bikes as $code => $bike) {
            $chart = $charts[$bike['chart']] ?? null;
            if (! $chart) {
                $stats['thieu_bang_co']++;
                $warnings[] = "$code · Thiếu bảng cỡ còn hạn đã đối chiếu hãng.";
            } elseif ($missing = array_diff($bike['frames'], $chart)) {
                $stats['bang_co_thieu_khung']++;
                $warnings[] = "$code · Bảng cỡ thiếu ".count($missing).' cỡ khung đang bán ('.implode(', ', $missing).').';
            }
        }

        return $this->report($stats, $rows, $errors, $warnings);
    }

    private function report(array $stats, array $rows, array $errors, array $warnings): int
    {
        $stats += ['loi' => count($errors), 'canh_bao' => count($warnings)];
        $ready = ! $errors && ! $warnings && $stats['dau_vao'] > 0
            && $stats['ban_moi_nhat_cong_khai'] === $stats['dau_vao'] && $stats['cho_doi_chieu'] === 0;
        if ($this->option('json')) {
            $this->line(json_encode(['san_sang' => $ready, 'tong' => $stats, 'nguon' => $rows, 'loi' => $errors, 'canh_bao' => $warnings],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        } else {
            foreach ($errors as $error) {
                $this->error($error);
            }
            foreach ($warnings as $warning) {
                $this->warn($warning);
            }
            $this->table(['Chỉ số', 'Số lượng'], array_map(null, array_keys($stats), array_values($stats)));
            $this->line($ready ? 'Đủ điều kiện cho toàn bộ danh sách.' : 'Chưa đủ điều kiện cho toàn bộ danh sách.');
        }

        return $errors || ($this->option('strict') && ! $ready) ? self::FAILURE : self::SUCCESS;
    }
}
