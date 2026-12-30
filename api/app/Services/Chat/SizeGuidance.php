<?php

namespace App\Services\Chat;

use App\Models\NguonTriThuc;
use App\Services\Rag\KnowledgeReader;

/** Mô tả màu và nhãn khung để khách thử xe. Không biến mẫu chưa kiểm cỡ thành thẻ gợi ý. */
final readonly class SizeGuidance
{
    public function __construct(private CatalogSearch $search, private KnowledgeReader $reader) {}

    public function explain(array $filters, string $text, bool $preview, array $excludeProducts): array
    {
        $height = $filters['chieu_cao_cm'];
        unset($filters['chieu_cao_cm']);
        if (! array_diff_key($filters, ['nhom' => true, 'phong_cach' => true, 'boi_canh_di_xe' => true, 'quang_duong_km' => true])) {
            return ['noi_dung' => "Với chiều cao $height cm, mình cần đối chiếu bảng cỡ riêng của từng mẫu. Bạn định dùng xe để đi đâu và muốn chi khoảng bao nhiêu?"];
        }

        // Chỉ bỏ chiều cao ở bản sao. Vẫn kiểm tra giá, tồn, mục đích và các điều kiện loại.
        $options = $this->search->search($filters, $preview, $excludeProducts)['san_pham'];
        // Bảng từng được duyệt nhưng đã thu hồi, hết hạn hoặc sai phiên bản không phải mẫu thiếu dữ liệu ban đầu.
        $reviewed = NguonTriThuc::where('loai', 'bang_co')->whereNotNull('ngay_duyet')
            ->whereIn('ma_san_pham', array_column($options, 'ma_san_pham'))->pluck('ma_san_pham')->flip();
        $style = ! isset($filters['phong_cach']) && ShoppingLanguage::asksAboutStyle($text);
        $preferred = $filters['mau_sac'] ?? $filters['uu_tien_mau_sac'] ?? null;
        $descriptions = $colors = $checks = $examples = [];
        foreach ($options as $card) {
            if ($preferred && $card['mau_sac'] !== $preferred) {
                continue;
            }
            $chart = $this->reader->sizeRanges($card['ma_san_pham'], $height, $preview);
            if (! $chart && $reviewed->has($card['ma_san_pham'])) {
                continue;
            }
            $frame = $card['kich_thuoc_khung'];
            // Có bảng cho khung này nhưng chiều cao nằm ngoài khoảng khác với thiếu bảng.
            if ($chart && in_array($frame, array_column($chart['nguon']['du_lieu_co']['khoang'], 'khung'), true)) {
                continue;
            }
            // Không dùng điểm xếp hạng đã tính khi chưa kiểm cỡ.
            unset($card['xep_hang']);
            $examples[] = $card;
            $description = $card['ten_san_pham'];
            if ($card['mau_sac']) {
                $colors[] = $color = mb_strtolower($card['mau_sac']);
                if ($style || $preferred) {
                    $description .= ' màu '.$color;
                }
            }
            if (! $style && $frame && $frame !== 'khong_ap_dung') {
                $description .= ' (khung '.$frame.')';
            }
            if ($card['minh_hoa']) {
                $description .= ' [minh họa]';
            }
            $descriptions[] = $description;
            $checks[$card['ma_bien_the']] = self::fingerprint($card);
        }
        if (! $descriptions) {
            return [];
        }

        $purpose = ShoppingFilters::purposeLabel($filters['muc_dich'] ?? []);
        $budget = isset($filters['gia_den'])
            ? ($filters['gom_gia_den'] ? ' tối đa ' : ' dưới ').number_format($filters['gia_den'], 0, ',', '.').' ₫' : '';
        $names = count($descriptions) === 2 ? implode(' và ', $descriptions) : implode(', ', $descriptions);
        $colors = array_unique($colors);
        if ($preferred) {
            $message = "Trong nhóm xe$purpose$budget, $names đúng màu bạn chọn. Với chiều cao $height cm, bạn nên thử xe trực tiếp vì mình chưa có bảng cỡ cho khung này.";
        } elseif ($style) {
            $message = "Nếu chọn xe$purpose$budget theo màu, bạn có thể xem $names. Mình chưa xác nhận được cỡ khung cho chiều cao $height cm. ";
            $message .= count($colors) === 2
                ? 'Bạn thích màu '.implode(' hay ', $colors).'?'
                : 'Bạn thích màu nào để mình lọc tiếp?';
        } else {
            $message = "Để chọn xe$purpose$budget, bạn có thể xem $names. ";
            $message .= "Với chiều cao $height cm, mình chưa thể xác nhận xe nào vừa vì thiếu bảng cỡ cho đúng mẫu. Bạn nên thử xe trực tiếp.";
        }

        return ['noi_dung' => $message, 'doi_chieu_khung' => $checks, 'mau_tham_khao' => $examples];
    }

    // Chỉ lưu dấu đối chiếu trong metadata. Khi đọc lịch sử, bỏ mô tả nếu SKU đã đổi.
    public static function fingerprint(array $card): string
    {
        return hash('sha256', json_encode([$card['ma_san_pham'], $card['ten_san_pham'], $card['ma_sku'],
            $card['mau_sac'], $card['kich_thuoc_khung'], $card['minh_hoa'], $card['gia_ban'], $card['con_hang']], JSON_THROW_ON_ERROR));
    }
}
