<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;
use App\Services\ProductCatalog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Phiếu biên tập dùng chung giữa các máy. Quyền công bố vẫn thuộc KnowledgeReview. */
final class KnowledgeChecklist
{
    private array $entries = [];

    public function __construct(?string $file = null)
    {
        $groups = (new KnowledgeFile($file ?? resource_path('rag/review.json')))->read();
        foreach ($groups as $group) {
            if (! is_array($group) || count($group) !== 4
                || ! in_array($group['ket_luan'] ?? null, ['de_nghi_duyet', 'can_xac_minh', 'minh_hoa'], true)
                || ! is_string($group['doi_chieu'] ?? null) || trim($group['doi_chieu']) === ''
                || ! is_string($group['ghi_chu'] ?? null) || trim($group['ghi_chu']) === ''
                || ! is_array($group['nguon'] ?? null) || ! $group['nguon']) {
                throw new InvalidArgumentException('Nhóm rà soát không hợp lệ trong review.json.');
            }
            foreach ($group['nguon'] as $code => $stamp) {
                if (! is_string($code) || ! KnowledgeCode::valid($code) || isset($this->entries[$code])
                    || ! is_string($stamp) || ! preg_match('/\A[a-f0-9]{64}\z/', $stamp)) {
                    throw new InvalidArgumentException('Mã nguồn trùng, sai mã hoặc thiếu dấu rà soát trong review.json.');
                }
                $this->entries[$code] = ['dau_ra_soat' => $stamp] + array_diff_key($group, ['nguon' => true]);
            }
        }
    }

    public function codes(): array
    {
        return array_keys($this->entries);
    }

    public function recommendedCodes(): array
    {
        return array_keys(array_filter($this->entries, fn ($entry) => $entry['ket_luan'] === 'de_nghi_duyet'));
    }

    /** Dấu riêng cho biên tập. Không dùng ID MySQL, số phiên bản, giá hoặc lượng tồn. */
    public static function stamp(KnowledgeDocument $document, array $frames): string
    {
        $frames = array_values(array_unique($frames));
        sort($frames, SORT_STRING);

        return hash('sha256', json_encode(KnowledgeDocument::canonical([
            'review-v1', $document->code, $document->type, $document->title, $document->productPath,
            $document->sizes, $document->expires, $document->metadata, $document->chunks, $frames,
        ]), JSON_THROW_ON_ERROR));
    }

    public function assess(KnowledgeDocument $document, array $frames): array
    {
        $stamp = self::stamp($document, $frames);
        $entry = $this->entries[$document->code] ?? null;
        $result = ['dau_hien_tai' => $stamp, 'dau_ra_soat' => $entry['dau_ra_soat'] ?? null];
        if (! $entry || ! hash_equals($entry['dau_ra_soat'], $stamp)) {
            return $result + [
                'ket_luan' => 'can_ra_soat_lai', 'doi_chieu' => $entry['doi_chieu'] ?? null,
                'ghi_chu' => $entry ? 'Nội dung, tài liệu hoặc tập khung đã thay đổi. Đọc và đối chiếu lại.' : 'Mã mới chưa có phiếu biên tập.',
            ];
        }

        if ($entry['ket_luan'] === 'de_nghi_duyet') {
            $reason = match (true) {
                ! GuideEvidence::permits($document->code, $document->digest, now('UTC')) => 'Bài kỹ thuật ngoài hạn đối chiếu hoặc sai phiên bản. Kiểm tra lại tài liệu.',
                ($document->metadata['nguon_goc'] ?? null) === 'minh_hoa' => 'Xe minh họa không phải tài liệu hãng.',
                $document->sizes !== null && array_diff($frames, array_column($document->sizes, 'khung')) !== [] => 'Bảng cỡ thiếu khung đang bán.',
                $document->type === 'bang_co' && ($document->metadata['xac_minh'] ?? null) !== 'da_doi_chieu' => 'Chưa đối chiếu bảng cỡ.',
                default => null,
            };
            if ($reason !== null) {
                return $result + ['ket_luan' => 'can_xac_minh', 'ghi_chu' => $reason] + $entry;
            }
            if ($evidence = GuideEvidence::details($document->code, $document->digest)) {
                $result['doi_chieu_ky_thuat'] = $evidence;
            }
        }

        return $result + $entry;
    }

    public function assessCatalog(KnowledgeDocument $document, ProductCatalog $catalog): array
    {
        $frames = [];
        if ($document->productId !== null) {
            $query = $catalog->candidateVariants([])->where('ma_san_pham', $document->productId)
                ->where('kich_thuoc_khung', '<>', 'khong_ap_dung');
            if (DB::transactionLevel() > 0) {
                $query->sharedLock();
            }
            $frames = $query->pluck('kich_thuoc_khung')->all();
        }

        return $this->assess($document, $frames);
    }

    /** Chỉ đưa khuyến nghị cho bản hiện tại còn nguyên vẹn, kể cả khi xem URL của bản cũ. */
    public function preview(NguonTriThuc $source, SourceLibrary $library, ProductCatalog $catalog): array
    {
        $unavailable = ['ket_luan' => 'khong_kha_dung', 'ghi_chu' => 'Kiểm tra phiên bản, hạn, trạng thái và nội dung bằng rag:audit.'];
        if ($source->het_hieu_luc?->lte(now('UTC')) || $source->needsChartReference()
            || ! NguonTriThuc::readable(true)->whereKey($source->id)->exists()) {
            return $unavailable;
        }
        try {
            $document = $library->get($source->ma_nguon);
        } catch (InvalidArgumentException) {
            return $unavailable;
        }
        if (! $document->matches($source)) {
            return $unavailable;
        }

        return $this->assessCatalog($document, $catalog);
    }
}
