<?php

namespace App\Console\Commands;

use App\Models\NguonTriThuc;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\SourceLibrary;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class AuditKnowledge extends Command
{
    protected $signature = 'rag:audit {--json : Xuất báo cáo máy đọc được}';

    protected $description = 'Đối chiếu nguồn, bản nháp và tài liệu hãng. Chỉ đọc, không duyệt hay ghi dữ liệu.';

    public function handle(SourceLibrary $library, KnowledgeReader $reader): int
    {
        $stats = [
            'dau_vao' => 0, 'da_luu' => 0, 'cong_khai_hop_le' => 0, 'minh_hoa' => 0,
            'cho_doi_chieu' => 0, 'da_doi_chieu' => 0, 'bang_co' => 0, 'thieu_bang_co' => 0,
        ];
        $errors = $warnings = $rows = $seen = [];
        try {
            $codes = $library->codes();
            $references = $library->referenceCodes();
        } catch (InvalidArgumentException $e) {
            return $this->report($stats, [], [$e->getMessage()], []);
        }
        $stats['dau_vao'] = count($codes);
        $saved = NguonTriThuc::query()->distinct()->pluck('ma_nguon')->all();
        $stats['da_luu'] = count($saved);
        foreach (array_diff($references, $codes) as $code) {
            $errors[] = "$code · Tham chiếu không có nguồn đang hiển thị.";
        }
        foreach (array_diff($saved, $codes) as $code) {
            $warnings[] = "$code · Nguồn đã ẩn, đổi mã hoặc bị gỡ. Kiểm tra bản công khai và thu hồi nếu cần.";
        }
        foreach (NguonTriThuc::published()->with('chunks')->lazyById(25) as $source) {
            if ($reader->current($source)) {
                $stats['cong_khai_hop_le']++;
            } else {
                $warnings[] = "{$source->ma_nguon} · Bản từng duyệt đã bị bộ đọc loại, cần rà soát.";
            }
        }

        foreach ($codes as $code) {
            $row = ['ma_nguon' => $code, 'trang_thai' => 'loi'];
            try {
                $document = $library->get($code);
                $meta = $document->metadata;
                $row['dau_tu_lieu'] = $meta['dau_tu_lieu'] ?? null;
                $row['nguon_goc'] = $meta['nguon_goc'];
                $row['xac_minh'] = $meta['xac_minh'] ?? null;
                if ($document->expires !== null && $document->expires <= now('UTC')->toDateTimeString()) {
                    throw new InvalidArgumentException('Nguồn đã hết hạn.');
                }
                if ($document->type === 'san_pham') {
                    $stats[$meta['xac_minh']]++;
                    if (! $meta['thong_so']) {
                        $warnings[] = "$code · Chưa có thông số trong danh sách cho phép.";
                    }
                    if ($meta['nguon_goc'] !== 'minh_hoa' && in_array($meta['danh_muc'], ['Đường trường', 'Địa hình', 'Đường phố', 'Gravel'], true)
                        && ! in_array('co-'.$meta['slug'], $codes, true)) {
                        $stats['thieu_bang_co']++;
                        $warnings[] = "$code · Thiếu bảng cỡ của mẫu xe.";
                    }
                }
                if ($document->type === 'bang_co') {
                    $stats['bang_co']++;
                    if (! $meta['tai_lieu']) {
                        $warnings[] = "$code · Chưa có tài liệu hãng, không được công bố.";
                    }
                }
                $signature = $document->type.':'.LocalIndex::normalize($document->title);
                if (isset($seen[$signature])) {
                    $warnings[] = "$code · Trùng tên với {$seen[$signature]}, kiểm tra đúng mẫu và đời.";
                }
                $seen[$signature] = $code;
                if (in_array($document->type, ['faq', 'huong_dan'], true)) {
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
                    $latest->dang_dung => 'da_duyet',
                    $latest->ngay_duyet !== null => 'da_thu_hoi',
                    default => 'ban_nhap',
                };
                if (in_array($row['trang_thai'], ['thieu', 'can_nang_cap', 'lech'], true)) {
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

        return $this->report($stats, $rows, $errors, $warnings);
    }

    private function report(array $stats, array $rows, array $errors, array $warnings): int
    {
        $stats += ['loi' => count($errors), 'canh_bao' => count($warnings)];
        if ($this->option('json')) {
            $this->line(json_encode(['tong' => $stats, 'nguon' => $rows, 'loi' => $errors, 'canh_bao' => $warnings],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        } else {
            foreach ($errors as $error) {
                $this->error($error);
            }
            foreach ($warnings as $warning) {
                $this->warn($warning);
            }
            $this->table(['Chỉ số', 'Số lượng'], array_map(null, array_keys($stats), array_values($stats)));
        }

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
