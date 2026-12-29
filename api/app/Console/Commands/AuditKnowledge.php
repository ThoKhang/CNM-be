<?php

namespace App\Console\Commands;

use App\Models\NguonTriThuc;
use App\Models\Product;
use App\Services\Chat\CatalogPurpose;
use App\Services\ProductCatalog;
use App\Services\Rag\GuideEvidence;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeCode;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\LocalIndex;
use App\Services\Rag\SourceLibrary;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;

final class AuditKnowledge extends Command
{
    protected $signature = 'rag:audit {--json : Xuất báo cáo máy đọc được}
        {--review : Đối chiếu phiếu biên tập của từng nguồn}
        {--released : Kiểm tra chính xác phạm vi công bố theo phiếu, kể cả nguồn bị giữ lại}
        {--source= : Xem chi tiết một mã, vẫn kiểm toàn kho}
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
            'doi_chieu_ky_thuat_con_han' => 0, 'doi_chieu_ky_thuat_can_xem_lai' => 0,
        ];
        $errors = $warnings = $rows = $seen = $live = $charts = $bikes = [];
        $selected = $this->option('source');
        try {
            $codes = $library->codes();
            $references = $library->referenceCodes();
            if ($selected !== null && ! in_array($selected, $codes, true)) {
                throw new InvalidArgumentException('Không tìm thấy mã nguồn trong danh sách đầu vào.');
            }
            $checklist = $this->option('review') || $this->option('released') || $selected !== null ? app(KnowledgeChecklist::class) : null;
            if ($checklist) {
                foreach (array_diff($checklist->codes(), $codes) as $code) {
                    $warnings[] = "$code · Phiếu biên tập nằm ngoài danh sách hiện tại.";
                }
            }
        } catch (InvalidArgumentException $e) {
            return $this->report($stats, [], [$e->getMessage()], []);
        }
        $stats['dau_vao'] = count($codes);
        $saved = NguonTriThuc::query()->groupBy('ma_nguon')->selectRaw('ma_nguon, SUM(dang_dung OR cong_khai) AS active')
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
        $frames = $catalog->candidateVariants([])->where('kich_thuoc_khung', '<>', 'khong_ap_dung')
            ->orderBy('ma_sku')->get(['ma_san_pham', 'ma_sku', 'kich_thuoc_khung'])->groupBy('ma_san_pham');
        if ($checklist) {
            $specs = Product::whereKey($bicycleIds->keys()->merge($frames->keys())->unique()->values()->all())
                ->get(['ma_san_pham', 'thong_so_ky_thuat'])->keyBy('ma_san_pham');
            $stats['nhap_de_nghi_duyet'] = 0;
            $stats['da_duyet_dung_phieu'] = 0;
            $stats['cong_khai_can_kiem_tra'] = 0;
            $stats['muc_tieu_theo_phieu'] = count($checklist->recommendedCodes());
            $stats['phieu_ngoai_danh_sach'] = count(array_diff($checklist->codes(), $codes));
            $stats['dang_bat'] = array_sum($saved);
        }
        foreach ($codes as $code) {
            $row = ['ma_nguon' => $code, 'trang_thai' => 'loi', 'phien_ban_cong_khai' => $live[$code] ?? null];
            try {
                $document = $library->get($code);
                $meta = $document->metadata;
                if (! GuideEvidence::permits($code, $document->digest, now('UTC'))) {
                    $stats['doi_chieu_ky_thuat_can_xem_lai']++;
                    $warnings[] = "$code · Kiểm tra phiên bản và thời hạn đối chiếu kỹ thuật.";
                } elseif (GuideEvidence::details($code, $document->digest)) {
                    $stats['doi_chieu_ky_thuat_con_han']++;
                }
                $variants = $frames->get($document->productId) ?? collect();
                $labels = $variants->pluck('kich_thuoc_khung')->uniqueStrict()->values()->all();
                if ($checklist) {
                    $row['loai'] = $document->type;
                    $row['tieu_de'] = $document->title;
                    $row['het_hieu_luc'] = $document->expires;
                    $row['ra_soat'] = $checklist->assess($document, $labels);
                    if ($document->sizes !== null) {
                        $covered = array_column($document->sizes, 'khung');
                        $row['sku_thieu_co'] = $variants->reject(fn ($v) => in_array($v->kich_thuoc_khung, $covered, true))
                            ->pluck('kich_thuoc_khung', 'ma_sku')->all();
                    }
                }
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
                            'frames' => $labels,
                        ];
                        $row['khung_dang_ban'] = $bikes[$code]['frames'];
                        if ($checklist) {
                            $data = $specs->get($document->productId)?->thong_so_ky_thuat;
                            $basis = CatalogPurpose::basis($data);
                            $row['can_cu_muc_dich'] = $basis;
                            if ($basis === 'san_pham') {
                                $row['muc_dich'] = $data->muc_dich;
                            } elseif ($basis === 'khong_hop_le') {
                                $warnings[] = "$code · Kiểm tra lại danh sách mục đích của sản phẩm.";
                            }
                            $key = 'muc_dich_'.$basis;
                            $stats[$key] = ($stats[$key] ?? 0) + 1;
                        }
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
                    $latest->dang_dung || $latest->cong_khai => 'khong_kha_dung',
                    ($latest->nguoi_duyet !== null) !== ($latest->ngay_duyet !== null) => 'khong_kha_dung',
                    $latest->ngay_duyet !== null => 'da_thu_hoi',
                    default => 'ban_nhap',
                };
                if ($checklist && $latest) {
                    $row['id'] = (string) $latest->id;
                    if (in_array($row['trang_thai'], ['ban_nhap', 'da_duyet'], true)) {
                        $row['dau_noi_dung'] = $latest->dau_noi_dung;
                        if ($selected === $code) {
                            $row['noi_dung'] = array_column($document->chunks, 'noi_dung');
                        }
                    }
                }
                if (in_array($row['trang_thai'], ['ban_nhap', 'da_thu_hoi'], true)) {
                    $stats[$row['trang_thai']]++;
                } elseif ($row['trang_thai'] === 'da_duyet') {
                    $stats['ban_moi_nhat_cong_khai']++;
                } elseif ($row['trang_thai'] === 'khong_kha_dung') {
                    $errors[] = "$code · Trạng thái duyệt không hợp lệ hoặc bản đang bật không qua được kiểm tra công khai.";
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
            if ($checklist) {
                $verdict = $row['ra_soat']['ket_luan'] ?? null;
                if (! in_array($row['trang_thai'], ['ban_nhap', 'da_duyet'], true)) {
                    $verdict = 'khong_kha_dung';
                    $row['ra_soat'] = ['ket_luan' => $verdict, 'ghi_chu' => 'Kiểm tra phiên bản, trạng thái và nội dung trước khi rà soát.']
                        + ($row['ra_soat'] ?? []);
                }
                if ($verdict === 'can_ra_soat_lai') {
                    $warnings[] = "$code · ".$row['ra_soat']['ghi_chu'];
                }
                if ($row['phien_ban_cong_khai'] !== null && $verdict !== 'de_nghi_duyet') {
                    $warnings[] = "$code · Có bản công khai, cần kiểm tra lại với phiếu biên tập.";
                }
                $key = 'ra_soat_'.$verdict;
                $stats[$key] = ($stats[$key] ?? 0) + 1;
                if ($row['trang_thai'] === 'ban_nhap' && $verdict === 'de_nghi_duyet') {
                    $stats['nhap_de_nghi_duyet']++;
                }
                if ($row['phien_ban_cong_khai'] !== null) {
                    if ($row['trang_thai'] === 'da_duyet' && $verdict === 'de_nghi_duyet') {
                        $stats['da_duyet_dung_phieu']++;
                    } else {
                        $stats['cong_khai_can_kiem_tra']++;
                        $warnings[] = "$code · Bản công khai khác bản đang đề nghị duyệt. Đối chiếu và thu hồi nếu cần.";
                    }
                }
            }
            if ($selected === null || $code === $selected) {
                $rows[] = $row;
            }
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
        // So với số mã trong tệp, không giảm mẫu số khi mất nguồn hoặc khi dấu bị lệch.
        $target = $stats['muc_tieu_theo_phieu'] ?? 0;
        $released = ! $errors && $target > 0 && $stats['da_duyet_dung_phieu'] === $target
            && $stats['dang_bat'] === $target && $stats['cong_khai_hop_le'] === $target
            && $stats['phieu_ngoai_danh_sach'] === 0 && ($stats['ra_soat_can_ra_soat_lai'] ?? 0) === 0
            && $stats['doi_chieu_ky_thuat_can_xem_lai'] === 0;
        if ($this->option('json')) {
            $scope = isset($stats['muc_tieu_theo_phieu']) ? ['dung_pham_vi_duyet' => $released] : [];
            $this->output->writeln(json_encode($scope + ['san_sang' => $ready, 'tong' => $stats, 'nguon' => $rows, 'loi' => $errors, 'canh_bao' => $warnings],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);
        } else {
            if ($rows && $this->option('source') !== null) {
                $this->output->writeln(json_encode($rows[0], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), OutputInterface::OUTPUT_RAW);
            } elseif ($rows && $this->option('review')) {
                $this->table(['ID', 'Nguồn', 'Bản', 'MySQL', 'Biên tập', 'Đối chiếu'], array_map(fn ($row) => [
                    $row['id'] ?? '-', $row['ma_nguon'], $row['phien_ban'] ?? '-', $row['trang_thai'],
                    $row['ra_soat']['ket_luan'], $row['ra_soat']['doi_chieu'] ?? '-',
                ], $rows));
            }
            foreach ($errors as $error) {
                $this->error($error);
            }
            foreach ($warnings as $warning) {
                $this->warn($warning);
            }
            $this->table(['Chỉ số', 'Số lượng'], array_map(null, array_keys($stats), array_values($stats)));
            $this->line($ready ? 'Đủ điều kiện cho toàn bộ danh sách.' : 'Chưa đủ điều kiện cho toàn bộ danh sách.');
            if ($this->option('released')) {
                $this->line($released ? 'Đúng phạm vi công bố theo phiếu.' : 'Chưa khớp phạm vi công bố theo phiếu.');
            }
        }

        return $errors || ($this->option('strict') && ! $ready) || ($this->option('released') && ! $released)
            ? self::FAILURE : self::SUCCESS;
    }
}
