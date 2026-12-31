<?php

namespace App\Services\Rag;

use App\Services\Chat\CatalogPurpose;
use App\Services\Chat\CatalogSearch;
use App\Services\Chat\KnowledgeIntent;
use App\Services\ProductCatalog;
use InvalidArgumentException;

/** Truy hồi tại máy từ ID do phiên đã phân quyền xác định. Không tiếp nhận lịch sử tin. */
final readonly class ContextualKnowledge
{
    private const PURPOSES = [
        'di_hoc' => 'đi học', 'di_lam' => 'đi làm', 'duong_mon' => 'đi đường mòn',
        'di_tour' => 'đi tour', 'toc_do' => 'tập tốc độ', 'the_thao' => 'tập thể thao',
    ];

    private const GUIDES = [
        'dia-hinh' => 'Chọn xe địa hình cho đường mòn',
        'duong-truong' => 'Chọn xe đường trường cho đường nhựa',
        'do-thi' => 'Chọn xe đô thị để đi học đi làm',
        'gravel' => 'Chọn xe gravel cho đường hỗn hợp',
    ];

    public function __construct(
        private KnowledgeReader $reader,
        private ProductCatalog $catalog,
        private SemanticSearch $search,
    ) {}

    /** Truy vấn cấu trúc phạm vi một mẫu. Yêu cầu đủ mọi trường trên cùng một đoạn. */
    public function product(string $productId, string $intent, array $purposes = [], ?float $height = null): ?array
    {
        if ($purpose = KnowledgeIntent::purpose($intent)) {
            $purposes = [$purpose];
            $intent = 'nhu_cau';
        }
        $chart = $intent === 'vua';
        $description = in_array($intent, ['mo_ta', 'nhu_cau'], true);
        $attributes = KnowledgeIntent::fields($intent);
        if (($chart && ! $height) || (! $chart && ! $description && ! $attributes)) {
            return null;
        }
        $source = $this->reader->productSource($productId, $chart ? 'bang_co' : 'san_pham');
        if (! $source) {
            return null;
        }
        $slug = $source->publicMetadata()['slug'] ?? '';
        $question = $slug.' '.match (true) {
            $chart => 'chọn khung cho người cao '.$height.' cm',
            $description => 'mô tả mục đích',
            default => implode(' và ', $attributes).' gì',
        };
        $answer = null;
        foreach ($source->chunks as $chunk) {
            $ref = KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung);
            $fields = ModelEvidence::support($question, SemanticIndex::evidence($ref));
            if (! $fields || $ref['ma_san_pham'] !== $productId
                || ($chart && $fields !== ['khoang_chieu_cao'])
                || ($description && $fields !== ['mo_ta'])
                || ($attributes && (in_array('mo_ta', $fields, true) || count(array_unique($fields)) !== count($attributes)))) {
                continue;
            }
            if ($answer !== null) {
                return null;
            }
            try {
                $evidence = AnswerEvidence::from($question, $ref, $fields);
            } catch (InvalidArgumentException) {
                return null;
            }
            $text = implode(' ', $evidence->sentences);
            if ($intent === 'nhu_cau') {
                $context = $this->purposeContext($productId, $purposes);
                if (! $context) {
                    return null;
                }
                $text = $context.' '.$text;
            }
            $answer = [$text, AnswerEvidence::reference($ref)];
        }

        return $answer;
    }

    /** Nêu căn cứ lọc riêng với mô tả hãng. Không suy diễn rằng cỡ và giá cũng đáp ứng. */
    private function purposeContext(string $productId, array $purposes): ?string
    {
        if (! $purposes || array_diff($purposes, array_keys(self::PURPOSES))) {
            return null;
        }
        $product = $this->catalog->visible()->with('category')->find($productId);
        if (! $product || ! in_array($product->category?->duong_dan_tinh, array_keys(self::GUIDES), true)) {
            return null;
        }
        $specs = $product->thong_so_ky_thuat;
        $basis = CatalogPurpose::basis($specs);
        $matches = match ($basis) {
            'danh_muc' => array_all($purposes, fn ($purpose) => in_array($product->category->duong_dan_tinh, CatalogPurpose::groups($purpose, $purposes), true)),
            'san_pham' => CatalogPurpose::matches($specs, $purposes),
            default => null,
        };
        if ($matches === null) {
            return null;
        }

        $needs = implode(' và ', array_map(fn ($purpose) => self::PURPOSES[$purpose], $purposes));
        $reason = $basis === 'san_pham' ? 'mục đích ghi trong danh mục' : 'phân loại dòng xe tại cửa hàng';

        return $matches ? "Theo $reason, mẫu này khớp tiêu chí $needs. Cần kiểm tra riêng cỡ và giá."
            : "Theo $reason, chưa đủ căn cứ để xác nhận mẫu này đáp ứng đầy đủ nhu cầu $needs.";
    }

    /** Không chọn bừa một dòng xe khi danh sách có nhiều loại. */
    public function category(array $productIds): ?string
    {
        $products = $this->catalog->visible()->with('category')->whereKey($productIds)->get();
        $groups = $products->pluck('category.duong_dan_tinh')->unique();

        return $products->count() === count(array_unique($productIds)) && $groups->count() === 1 ? $groups->first() : null;
    }

    /** Chỉ đổi câu định nghĩa ngắn sang tên dòng, không bỏ qua điều kiện đi kèm. */
    public static function definition(string $text): ?string
    {
        if (! preg_match('/^(?:(?:cho (?:toi|minh|em) hoi|giai thich) )?(?:dong )?(?:xe (?:dap )?)?(.+?) la (?:xe |dong xe )?gi(?: vay| the)?$/D', $text, $parts)) {
            return null;
        }

        return match ($parts[1]) {
            'road', 'road bike', 'duong truong' => 'duong-truong',
            'mtb', 'mountain bike', 'dia hinh' => 'dia-hinh',
            'do thi', 'duong pho', 'pho' => 'do-thi',
            'gravel' => 'gravel',
            default => null,
        };
    }

    /** Dùng đúng bài của dòng xe. Một kết quả cùng chủ đề nhưng khác dòng vẫn bị loại. */
    public function guide(string $category): array
    {
        $question = self::GUIDES[$category] ?? null;
        if (! $question) {
            return GroundedAnswer::stop('hoi_lai', 'Bạn muốn tìm hiểu dòng xe nào, chẳng hạn xe địa hình hoặc gravel?');
        }
        $result = $this->search->hybrid($question, 'huong_dan', offline: true);
        $citation = $result['citation'];
        if ($result['action'] !== 'select' || ($citation['ma_nguon'] ?? null) !== 'hd-'.$category
            || $citation['loai'] !== 'huong_dan' || $citation['ma_san_pham'] !== null) {
            return GroundedAnswer::stop();
        }
        try {
            $evidence = AnswerEvidence::from($question, $citation, []);
        } catch (InvalidArgumentException) {
            return GroundedAnswer::stop();
        }

        return CatalogSearch::response('tu_van', $citation['tieu_de'].'. '.$evidence->quote(), [], [AnswerEvidence::reference($citation)])
            + ['tham_chieu_nguon' => true];
    }
}
