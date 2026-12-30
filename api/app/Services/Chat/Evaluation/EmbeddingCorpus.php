<?php

namespace App\Services\Chat\Evaluation;

use App\Models\NguonTriThuc;
use App\Services\Rag\EmbeddingProfile;
use App\Services\Rag\EmbeddingStore;
use App\Services\Rag\EmbeddingVector;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\LocalIndex;
use InvalidArgumentException;

/** Bộ 4C.4 cố định một đoạn mỗi nguồn. Chỉ xuất thống kê và dấu phiên bản ra ngoài. */
final class EmbeddingCorpus
{
    public const FINGERPRINT = 'f4f421889ea6f933dc1be66c28bedfbfc588551249f27913a45d8430d6fbfd2b';

    public function __construct(private readonly EmbeddingStore $store) {}

    public const VALIDATION_FINGERPRINT = 'f8ea24fc4f9339821ab2bddff2412e9612670e2677fa1074f96967a99d4f12e0';

    private const FAQ_FINGERPRINT = 'ffa4999e71702a5932300159235cd3f19971e4fde288588020f74fff4f8e25cd';

    public function dataset(string $suite = '4c4'): array
    {
        $base = self::signed('4c4', self::FINGERPRINT);

        // Hai bộ cũ vẫn chạy trên kho 137 nguồn trước khi duyệt. Từ FAQ đầu tiên
        // phải đối chiếu đủ cả đợt, không cho phép đo trên một phần kho mới.
        $faq = self::signed('8a', self::FAQ_FINGERPRINT);
        if ($suite === '8a' || NguonTriThuc::published()->whereIn('ma_nguon', array_keys($faq['documents']))->exists()) {
            $base['documents'] += $faq['documents'];
        }

        return match ($suite) {
            '8a' => ['questions' => $faq['questions'], 'documents' => $base['documents'], 'sha256' => self::FAQ_FINGERPRINT],
            '4c4' => $base + ['sha256' => self::FINGERPRINT],
            '4c5' => self::signed('4c5', self::VALIDATION_FINGERPRINT) + [
                'documents' => $base['documents'], 'sha256' => self::VALIDATION_FINGERPRINT,
            ],
            default => throw new InvalidArgumentException('Bộ đo phải là 4c4, 4c5 hoặc 8a.'),
        };
    }

    private static function signed(string $name, string $expected): array
    {
        $bytes = @file_get_contents(resource_path("evaluation/$name.json"), length: KnowledgeFile::MAX_BYTES + 1);
        $bytes = str_replace("\r\n", "\n", (string) $bytes);
        if (! hash_equals($expected, hash('sha256', $bytes))) {
            throw new InvalidArgumentException("Bộ đề $name bị thiếu hoặc khác bản đã chốt.");
        }

        return KnowledgeFile::decode($bytes, "$name.json", false);
    }

    public function load(array $expected, bool $rank = false, bool $withEvidence = false): array
    {
        $rows = $this->store->evaluationSnapshot();
        $evidence = [];
        $seen = $versions = $fingerprints = $types = $semantic = $lexical = $issues = [];
        foreach ($rows as $item) {
            $code = $item['code'];
            if (isset($seen[$code])) {
                $issues[$code] = 'nhieu_doan';

                continue;
            }
            $seen[$code] = true;
            // ID sản phẩm khác nhau giữa các máy. Khóa bài theo mã và văn bản công khai,
            // vẫn kiểm tra dấu phiên bản trong MySQL bằng EmbeddingStore.
            if (! isset($expected[$code]) || ! hash_equals($expected[$code], hash('sha256', $item['text']))) {
                $issues[$code] = 'khac_bo_de';

                continue;
            }
            if ($item['vector'] === null) {
                $issues[$code] = 'thieu_vector_hoac_khong_khop_phieu';

                continue;
            }
            $vector = EmbeddingVector::validate($item['vector']);
            $fingerprint = hash('sha256', pack('E*', ...$vector));
            if (isset($fingerprints[$fingerprint])) {
                $issues[$code] = 'trung_vector';

                continue;
            }
            $fingerprints[$fingerprint] = $code;
            $versions[$code] = [$item['version'], $item['digest'], $fingerprint];
            $types[$code] = $item['type'];
            if ($withEvidence) {
                $evidence[$code] = array_intersect_key($item, array_flip(['title', 'body', 'metadata', 'sizes', 'type']));
            }
            if ($rank) {
                $semantic[$code] = $vector;
                $lexical[$code] = LocalIndex::vector(LocalIndex::normalize($item['text']));
            }
        }
        foreach (array_diff_key($expected, $seen) as $code => $digest) {
            $issues[$code] = 'khong_con_hop_le';
        }
        ksort($versions);
        ksort($types);
        ksort($issues);
        $audit = [
            'expected' => count($expected), 'observed' => count($rows), 'ready' => count($versions),
            'dimensions' => EmbeddingProfile::DIMENSIONS, 'by_type' => array_count_values($types),
            'corpus_sha256' => hash('sha256', json_encode($versions, JSON_THROW_ON_ERROR)),
            'issues' => $issues, 'valid' => count($expected) > 0 && $issues === [] && count($expected) === count($versions),
        ];

        return [$audit, $semantic, $lexical, $types, $audit['valid'] ? $evidence : []];
    }
}
