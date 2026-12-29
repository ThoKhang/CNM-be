<?php

namespace App\Services\Rag;

use App\Models\NguonTriThuc;

final class RetrievalScore
{
    private array $stamps = [];

    /** @param iterable<NguonTriThuc> $rows */
    public function __construct(iterable $rows)
    {
        foreach ($rows as $row) {
            $this->stamps[$row->ma_nguon.'@'.$row->phien_ban] = in_array($row->loai, ['faq', 'huong_dan'], true)
                ? $row->dau_noi_dung : ($row->metadata['dau_tu_lieu'] ?? null);
        }
    }

    /** Trả thứ hạng từ 1 của bản đầu tiên khớp mã và dấu. */
    public function rank(array $case, array $refs): ?int
    {
        $stamp = $case['dau_tu_lieu'] ?? $case['dau_bai'] ?? null;
        foreach (array_values($refs) as $i => $ref) {
            $matches = $stamp !== null
                ? str_starts_with($ref, $case['code'].'@') && ($this->stamps[$ref] ?? null) === $stamp
                : $ref === $case['code'].'@'.$case['version'];
            if ($matches) {
                return $i + 1;
            }
        }

        return null;
    }

    /** Đáp án là dữ liệu do người biên tập chốt, không suy ngược từ bảng hiện hành. */
    public static function checks(array $case, array $top): array
    {
        $checks = [];
        if (isset($case['thong_so'])) {
            $checks['thong_so'] = KnowledgeDocument::canonical($case['thong_so'])
                === KnowledgeDocument::canonical($top['thong_so_phu_hop'] ?? []);
        }
        if (isset($case['khung'])) {
            $expected = str_replace('M/L', 'ML', $case['khung']);
            $actual = str_replace('M/L', 'ML', array_column($top['khoang_phu_hop'] ?? [], 'khung'));
            sort($expected, SORT_STRING);
            sort($actual, SORT_STRING);
            $checks['khung'] = isset($top['khoang_phu_hop']) && $actual === $expected;
        }
        if (isset($case['khung_hoi'])) {
            $checks['khung_hoi'] = str_replace('M/L', 'ML', $top['khung_hoi'] ?? '') === str_replace('M/L', 'ML', $case['khung_hoi'])
                && ($top['ket_qua_khung_hoi'] ?? null) === $case['ket_qua_khung_hoi'];
        }

        return $checks;
    }
}
