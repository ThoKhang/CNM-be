<?php

namespace App\Services\Chat;

use App\Services\ProductCatalog;
use App\Services\Rag\AnswerEvidence;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\ModelEvidence;
use App\Services\Rag\SemanticIndex;
use InvalidArgumentException;

/** Đặc tính ở cấp mẫu xe dựa vào tài liệu duyệt. Giá, tồn và cỡ đang bán thuộc đúng SKU. */
final readonly class ProductFacts
{
    public function __construct(
        private ProductCatalog $catalog,
        private KnowledgeReader $knowledge,
    ) {}

    /** @param array<int, array> $chosen Thẻ vừa kiểm tra, khóa là vị trí gốc từ 1. */
    public function describe(array $chosen, string $intent, ?float $height): array
    {
        $cards = array_values($chosen);
        $mode = count($cards) === 2 ? 'so_sanh' : 'tu_van';
        $lines = $sources = [];
        foreach ($chosen as $position => $card) {
            $label = 'Xe '.$position.' · '.$card['ten_san_pham'].' ('.$card['ma_sku'].')';
            if (isset(ProductReference::SPECS[$intent]) || $intent === 'vua') {
                $fact = $intent === 'vua' ? $this->fit($card, $height) : $this->spec($card['ma_san_pham'], ProductReference::SPECS[$intent]);
                if (! $fact) {
                    $what = $intent === 'vua' ? 'bảng cỡ phù hợp' : 'thông số được hỏi';

                    return CatalogSearch::response('thieu_nguon', "Xe $position chưa có nguồn đã duyệt xác nhận $what. Bạn có thể nhờ nhân viên kiểm tra phiên bản thực tế.");
                }
                [$text, $source] = $fact;
                $source['nhan'] = 'S'.(count($sources) + 1);
                $sources[] = $source;
                $lines[] = 'Xe '.$position.' · '.$text.' ['.$source['nhan'].']';

                continue;
            }
            $lines[] = $label.' — '.$this->live($card, $intent);
        }
        if ($intent === 'so_sanh') {
            $difference = abs($cards[0]['gia_ban'] - $cards[1]['gia_ban']);
            $cheaper = $cards[0]['gia_ban'] < $cards[1]['gia_ban'] ? array_key_first($chosen) : array_key_last($chosen);
            $lines[] = $difference ? "Xe $cheaper có giá thấp hơn ".self::money($difference).'.' : 'Hai cấu hình bằng giá.';
        }

        return CatalogSearch::response($mode, implode("\n", $lines), $cards, $sources);
    }

    private function live(array $card, string $intent): string
    {
        $stock = $card['con_hang'] ? 'còn hàng' : 'hết hàng';
        $price = self::money($card['gia_ban']);
        $frame = $card['kich_thuoc_khung'];
        $wheel = $card['kich_thuoc_banh'];
        $color = $card['mau_sac'];

        return match (true) {
            $intent === 'gia' => "$price, $stock.",
            $intent === 'ton' => ucfirst($stock).'.',
            $intent === 'co_3d' => $card['co_3d'] ? 'Có mô hình 3D cho cấu hình này.' : 'Chưa có mô hình 3D đang hiển thị cho cấu hình này.',
            $intent === 'co_khung' => $frame ? "Cấu hình đang xem có cỡ khung $frame." : 'Thẻ này chưa ghi cỡ khung.',
            $intent === 'mau', str_starts_with($intent, 'mau:'), str_starts_with($intent, 'bien_the:') => $this->variants($card, $intent),
            default => implode(', ', array_filter([$price, $stock, $color ? 'màu '.$color : null, $frame ? 'khung '.$frame : null, $wheel ? 'bánh '.$wheel : null])).'.',
        };
    }

    private function variants(array $card, string $intent): string
    {
        $parts = explode(':', $intent);
        $size = $parts[0] === 'bien_the' ? $parts[1] : null;
        $requested = $size ? ($parts[2] ?: null) : ($parts[1] ?? null);
        $variants = $this->catalog->candidateVariants([])->where('ma_san_pham', $card['ma_san_pham'])
            ->when($size, fn ($query) => $query->where('kich_thuoc_khung', $size))
            ->orderBy('ma_bien_the')->get(['mau_sac', 'kich_thuoc_khung', 'so_luong_ton']);
        $known = $available = [];
        foreach ($variants as $variant) {
            $color = trim((string) $variant->mau_sac);
            if ($color === '' || ($requested !== null && mb_strtolower($requested) !== mb_strtolower($color))) {
                continue;
            }
            $known[$color] = true;
            if ($variant->so_luong_ton > 0) {
                $available[$color] ??= [];
                if ($variant->kich_thuoc_khung) {
                    $available[$color][$variant->kich_thuoc_khung] = true;
                }
            }
        }
        if ($size) {
            $label = 'Cỡ '.$size.($requested ? ' màu '.$requested : '');
            if ($requested ? ! $known : $variants->isEmpty()) {
                return "$label chưa có trong các cấu hình đang bán của mẫu này.";
            }
            $stocked = $requested ? (bool) $available : $variants->contains(fn ($sku) => $sku->so_luong_ton > 0);

            return $label.($stocked ? ' còn hàng.' : ' đã hết hàng.');
        }
        if (! $known) {
            return $requested ? "Chưa thấy màu $requested trong các phiên bản đang bán của mẫu này." : 'Chưa có thông tin về màu của mẫu này.';
        }
        if (! $available) {
            return $requested ? "Có màu $requested nhưng hiện đã hết hàng." : 'Các màu đã ghi nhận đều đang hết hàng.';
        }
        $list = [];
        foreach ($available as $color => $frames) {
            $list[] = $color.($frames ? ' (cỡ '.implode(', ', array_keys($frames)).')' : '');
        }

        return 'Màu còn hàng của mẫu này gồm '.implode(', ', $list).'.';
    }

    public function fromProduct(string $productId, string $intent): array
    {
        if (! isset(ProductReference::SPECS[$intent])) {
            return CatalogSearch::response('hoi_lai', 'Mình mới có tài liệu của mẫu xe. Bạn gửi mã SKU hoặc chọn một cấu hình trong danh sách gợi ý để kiểm tra cụ thể nhé.');
        }
        $fact = $this->spec($productId, ProductReference::SPECS[$intent]);
        if (! $fact) {
            return CatalogSearch::response('thieu_nguon', 'Tài liệu đã duyệt của mẫu này chưa xác nhận thông số bạn hỏi.');
        }
        [$text, $ref] = $fact;

        return CatalogSearch::response('tu_van', $text.' [S1]', [], [$ref]) + ['tham_chieu_nguon' => true];
    }

    private function spec(string $productId, string $field): ?array
    {
        $source = $this->knowledge->productSource($productId, 'san_pham');
        if (! $source) {
            return null;
        }
        $question = ($source->publicMetadata()['slug'] ?? '').' '.$field.' gì';
        foreach ($source->chunks as $chunk) {
            $ref = KnowledgeReader::citation($source, $chunk->id, $chunk->noi_dung);
            $fields = ModelEvidence::support($question, SemanticIndex::evidence($ref));
            if (! $fields || in_array('mo_ta', $fields, true)) {
                continue;
            }
            try {
                $evidence = AnswerEvidence::from($question, $ref, $fields);
            } catch (InvalidArgumentException) {
                return null;
            }

            return [implode(' ', $evidence->sentences), AnswerEvidence::reference($ref)];
        }

        return null;
    }

    private function fit(array $card, float $height): ?array
    {
        $chart = $this->knowledge->sizeRanges($card['ma_san_pham'], $height);
        $frame = $card['kich_thuoc_khung'];
        if (! $chart || ! $frame) {
            return null;
        }
        $frames = array_column($chart['khoang_phu_hop'], 'khung');
        $name = $card['ten_san_pham'];
        $text = "$name, khung $frame. ";
        if (! $frames) {
            $text .= 'Chiều cao đã cho nằm ngoài các khoảng trong bảng cỡ của mẫu này.';
        } else {
            $text .= in_array($frame, $frames, true)
                ? 'Cỡ đang xem nằm trong khoảng tham khảo.'
                : 'Cỡ đang xem nằm ngoài khoảng tham khảo.';
            $text .= ' Cỡ theo bảng là '.implode(' hoặc ', $frames).'.';
            if (count($frames) > 1) {
                $text .= 'Chiều cao nằm ở vùng giao giữa các cỡ.';
            }
        }

        return [$text.' Bạn nên thử xe trước khi chọn.', AnswerEvidence::reference($chart['nguon'])];
    }

    private static function money(int $price): string
    {
        return number_format($price, 0, ',', '.').' ₫';
    }
}
