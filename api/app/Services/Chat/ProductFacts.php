<?php

namespace App\Services\Chat;

use App\Services\ProductCatalog;
use App\Services\Rag\AnswerEvidence;
use App\Services\Rag\ContextualKnowledge;
use App\Services\Rag\KnowledgeReader;

/** Đặc tính ở cấp mẫu xe dựa vào tài liệu duyệt. Giá, tồn và cỡ đang bán thuộc đúng SKU. */
final readonly class ProductFacts
{
    public function __construct(
        private ProductCatalog $catalog,
        private KnowledgeReader $knowledge,
        private ContextualKnowledge $context,
    ) {}

    /** Một số phụ kiện cũng có mã cỡ trong cột kích thước của biến thể. */
    public function hasAccessory(array $chosen): bool
    {
        return $this->catalog->visible()->whereKey(array_column($chosen, 'ma_san_pham'))
            ->whereHas('category', fn ($category) => $category->whereIn('duong_dan_tinh', CatalogVocabulary::ACCESSORIES))
            ->exists();
    }

    /** @param array<int, array> $chosen Thẻ vừa kiểm tra, khóa là vị trí gốc từ 1. */
    public function describe(array $chosen, string $intent, ?float $height, array $purposes = []): array
    {
        $cards = array_values($chosen);
        $mode = count($cards) === 2 ? 'so_sanh' : 'tu_van';
        $lines = $sources = [];
        foreach ($chosen as $position => $card) {
            $label = 'Mẫu '.$position.' · '.$card['ten_san_pham'].' ('.$card['ma_sku'].')';
            if (KnowledgeIntent::valid($intent) || $intent === 'vua') {
                $fact = $intent === 'vua' ? $this->fit($card, $height) : $this->context->product($card['ma_san_pham'], $intent, $purposes);
                if (! $fact) {
                    $what = $intent === 'vua' ? 'bảng cỡ phù hợp' : 'thông số được hỏi';

                    return CatalogSearch::response('thieu_nguon', "Mẫu $position chưa có nguồn đã duyệt xác nhận $what. Bạn có thể nhờ nhân viên kiểm tra phiên bản thực tế.");
                }
                [$text, $source] = $fact;
                $source['nhan'] = 'S'.(count($sources) + 1);
                $sources[] = $source;
                $lines[] = 'Mẫu '.$position.' · '.$text.' ['.$source['nhan'].']';

                continue;
            }
            $lines[] = $label.' — '.$this->live($card, $intent);
        }
        if ($intent === 'so_sanh') {
            $difference = abs($cards[0]['gia_ban'] - $cards[1]['gia_ban']);
            $cheaper = $cards[0]['gia_ban'] < $cards[1]['gia_ban'] ? array_key_first($chosen) : array_key_last($chosen);
            $lines[] = $difference ? "Mẫu $cheaper có giá thấp hơn ".self::money($difference).'.' : 'Hai cấu hình bằng giá.';
        }

        return CatalogSearch::response($mode, implode("\n", $lines), $cards, $sources);
    }

    private function live(array $card, string $intent): string
    {
        $stock = $card['con_hang'] ? 'còn hàng' : 'hết hàng';
        $price = self::money($card['gia_ban']);
        $frame = $card['kich_thuoc_khung'] === 'khong_ap_dung' ? null : $card['kich_thuoc_khung'];
        $wheel = $card['kich_thuoc_banh'] === 'khong_ap_dung' ? null : $card['kich_thuoc_banh'];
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
                if ($variant->kich_thuoc_khung && $variant->kich_thuoc_khung !== 'khong_ap_dung') {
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

    public function fromProduct(string $productId, string $intent, array $purposes, ?float $height): array
    {
        if ($intent !== 'vua' && ! KnowledgeIntent::valid($intent)) {
            return CatalogSearch::response('hoi_lai', 'Mình mới có tài liệu của mẫu xe. Bạn gửi mã SKU hoặc chọn một cấu hình trong danh sách gợi ý để kiểm tra cụ thể nhé.');
        }
        if ($intent === 'vua' && ! $height) {
            return CatalogSearch::response('hoi_lai', 'Bạn cao bao nhiêu? Hãy nhập một số đo như 170 cm để mình đối chiếu bảng cỡ của mẫu này.')
                + ['cho_chieu_cao' => true];
        }
        $fact = $this->context->product($productId, $intent, $purposes, $height);
        if (! $fact) {
            return CatalogSearch::response('thieu_nguon', $intent === 'vua'
                ? 'Chưa tìm thấy khoảng chiều cao phù hợp trong bảng cỡ đã xác minh của đúng mẫu này.'
                : 'Tài liệu đã duyệt của mẫu này chưa xác nhận đầy đủ thông tin bạn hỏi.');
        }
        [$text, $ref] = $fact;

        return CatalogSearch::response('tu_van', $text.' [S1]', [], [$ref]) + ['tham_chieu_nguon' => true];
    }

    private function fit(array $card, float $height): ?array
    {
        $chart = $this->knowledge->sizeRanges($card['ma_san_pham'], $height);
        $frame = $card['kich_thuoc_khung'];
        if (! $chart || ! $frame || ! in_array($frame, array_column($chart['nguon']['du_lieu_co']['khoang'], 'khung'), true)) {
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
