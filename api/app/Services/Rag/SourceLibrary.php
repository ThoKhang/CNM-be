<?php

namespace App\Services\Rag;

use App\Models\Product;
use App\Services\ProductCatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SourceLibrary
{
    private readonly KnowledgeFile $file;

    private readonly KnowledgeFile $showroom;

    public function __construct(
        private readonly ProductCatalog $catalog,
        ?string $file = null,
        private readonly SourceReferences $references = new SourceReferences,
    ) {
        $this->file = new KnowledgeFile($file ?? resource_path('rag/sources.json'));
        $this->showroom = new KnowledgeFile(resource_path('showroom.json'), list: false);
    }

    public function productCodes(): array
    {
        return $this->catalog->visible()->orderBy('ma_san_pham')->pluck('duong_dan_tinh')
            ->map(KnowledgeCode::product(...))->all();
    }

    /** Chỉ đọc tệp quản lý trong repo và các mẫu đang hiển thị trên cửa hàng. */
    public function codes(bool $catalogOnly = false): array
    {
        $entries = array_keys($this->entries());
        $products = $this->productCodes();
        if ($catalogOnly) {
            $entries = array_intersect($entries, array_map(fn ($code) => 'co-'.substr($code, 3), $products));
        }

        return [...$entries, ...$products];
    }

    public function referenceCodes(): array
    {
        return array_keys($this->references->entries());
    }

    public function get(string $code, bool $forEvidence = false): KnowledgeDocument
    {
        if (! KnowledgeCode::valid($code)) {
            throw new InvalidArgumentException('Mã nguồn không hợp lệ.');
        }
        if (str_starts_with($code, 'sp-')) {
            return $this->product($code, $this->visible(substr($code, 3)), $forEvidence);
        }

        $row = $this->entries()[$code] ?? throw new InvalidArgumentException('Mã chưa có trong danh sách nguồn.');
        $expires = SourceReferences::expiry($row['het_hieu_luc'] ?? null);

        $chart = str_starts_with($code, 'co-');
        $required = $chart ? ['khoang'] : ['tieu_de', 'tu_khoa', 'noi_dung'];
        $allowed = [...$required, 'ma_nguon', 'het_hieu_luc'];
        if (str_starts_with($code, 'hd-')) {
            $allowed[] = 'tham_khao';
        }
        if (array_diff($required, array_keys($row)) || array_diff(array_keys($row), $allowed)) {
            throw new InvalidArgumentException('Thiếu trường hoặc có trường ngoài danh sách cho phép.');
        }
        if ($chart) {
            return $this->chart($code, $this->visible(substr($code, 3)), $row['khoang'], $expires, $forEvidence);
        }
        foreach ($required as $key) {
            if (! is_string($row[$key])) {
                throw new InvalidArgumentException('Tiêu đề, từ khóa và nội dung phải là chuỗi.');
            }
        }

        $faq = str_starts_with($code, 'faq-');

        return new KnowledgeDocument($code, $faq ? 'faq' : 'huong_dan',
            $row['tieu_de'], $row['noi_dung'], $row['tu_khoa'], expires: $expires, metadata: [
                'schema' => 1, 'ngon_ngu' => 'vi', 'nguon_goc' => $faq ? 'cua_hang' : 'bien_soan',
                'tu_khoa' => KnowledgeText::clean($row['tu_khoa'], 255), 'tai_lieu' => null,
                ...(array_key_exists('tham_khao', $row) ? ['tham_khao' => GuideReferences::resolve($row['tham_khao'])] : []),
            ]);
    }

    private function entries(): array
    {
        $entries = $titles = [];
        foreach ($this->file->read() as $row) {
            $code = $row['ma_nguon'] ?? null;
            if (! is_string($code) || ! KnowledgeCode::valid($code) || str_starts_with($code, 'sp-') || isset($entries[$code])) {
                throw new InvalidArgumentException('Mã nguồn bị trùng hoặc không hợp lệ trong sources.json.');
            }
            if (is_string($row['tieu_de'] ?? null)) {
                $title = LocalIndex::normalize($row['tieu_de']);
                if (isset($titles[$title])) {
                    throw new InvalidArgumentException("Trùng tiêu đề đã chuẩn hóa giữa $code và {$titles[$title]}.");
                }
                $titles[$title] = $code;
            }
            $entries[$code] = $row;
        }

        return $entries;
    }

    private function visible(string $suffix): Product
    {
        $query = $this->catalog->visible();
        if (str_starts_with($suffix, '-')) {
            $query->whereRaw('CHAR_LENGTH(duong_dan_tinh) > ? AND SHA2(duong_dan_tinh, 256) = ?',
                [KnowledgeCode::MAX_INLINE_SLUG, substr($suffix, 1)]);
        } else {
            $query->where('duong_dan_tinh', $suffix);
        }
        $product = $query->first();
        if ($product && DB::transactionLevel() > 0) {
            $product = $this->currentProduct($product);
        }
        if (! $product || KnowledgeCode::product($product->duong_dan_tinh) !== 'sp-'.$suffix) {
            throw new InvalidArgumentException('Mẫu không tồn tại hoặc đã bị ẩn.');
        }

        return $product;
    }

    /**
     * Một giao dịch MySQL có thể đã giữ ảnh chụp cũ của danh mục. Đọc có khóa theo
     * khóa chính sau khi tìm ứng viên, tránh khóa cả danh mục khi tìm slug dài.
     * Khóa ở bảng ngoài không đảm bảo các truy vấn con cũng đọc dữ liệu mới.
     */
    private function currentProduct(Product $candidate): ?Product
    {
        $product = Product::whereKey($candidate->getKey())->where('trang_thai_ban', true)->sharedLock()->first();
        if (! $product) {
            return null;
        }
        $brand = $product->brand()->sharedLock()->first();
        if (! $brand?->trang_thai_hien_thi) {
            return null;
        }
        $category = $product->category()->sharedLock()->first();
        $parent = $category;
        $seen = [];
        while ($parent?->trang_thai_hien_thi && ! isset($seen[$parent->getKey()])) {
            $seen[$parent->getKey()] = true;
            if ($parent->ma_danh_muc_cha === null) {
                break;
            }
            $parent = $parent->parent()->sharedLock()->first();
        }
        if (! $parent?->trang_thai_hien_thi || $parent->ma_danh_muc_cha !== null) {
            return null;
        }
        $variants = $product->variants()->where('trang_thai_ban', true)->sharedLock()
            ->get(['ma_bien_the', 'ma_san_pham', 'kich_thuoc_khung', 'kich_thuoc_banh']);
        if ($variants->isEmpty()) {
            return null;
        }

        return $product->setRelation('brand', $brand)->setRelation('category', $category)->setRelation('variants', $variants);
    }

    private function product(string $code, Product $product, bool $forEvidence): KnowledgeDocument
    {
        $lines = [KnowledgeText::clean($product->mo_ta_chi_tiet, 12000)];
        $specs = (array) $product->thong_so_ky_thuat;
        $allowed = [];
        foreach (['Chất liệu', 'Thiết kế', 'Dung tích', 'Kiểu mũ', 'Vị trí', 'Loại bơm'] as $key) {
            if (isset($specs[$key])) {
                $allowed[$key] = KnowledgeText::clean($specs[$key], 200);
                $lines[] = $key.': '.$allowed[$key].'.';
            }
        }
        $metadata = $this->metadata($code, $product, $lines, $allowed, $forEvidence);
        $edition = $metadata['tai_lieu'];
        if (isset($edition['thong_so_hang'])) {
            $wheel = $edition['thong_so_hang']['Cỡ bánh'] ?? 'khong_ap_dung';
            if ($wheel === 'khong_ap_dung' && isset($allowed['Loại bơm']) !== isset($edition['thong_so_hang']['Đầu bơm'])) {
                throw new InvalidArgumentException('Hồ sơ bơm không khớp loại phụ kiện.');
            }
            if (array_diff($this->variants($product)->pluck('kich_thuoc_banh')->all(), [$wheel])) {
                throw new InvalidArgumentException('Cỡ bánh đang bán khác cấu hình hãng. Kiểm tra lại phiên bản xe.');
            }
            if (array_diff_assoc(array_intersect_key($allowed, $edition['thong_so_hang']), $edition['thong_so_hang'])) {
                throw new InvalidArgumentException('Thông số cửa hàng khác tài liệu hãng.');
            }
            $label = SourceReferences::label($edition);
            $lines[] = $wheel === 'khong_ap_dung'
                ? "Phụ kiện tham khảo theo trang hãng tại $label. Đối chiếu đúng quy cách trước khi chọn."
                : "Cấu hình tham khảo của hãng tại $label. Cần đối chiếu phiên bản xe thực tế.";
            foreach ($edition['thong_so_hang'] as $name => $value) {
                if (! isset($allowed[$name])) {
                    $lines[] = $name.': '.$value.'.';
                }
            }
            if (isset($metadata['goi_y_bien_soan'])) {
                $lines[] = 'Gợi ý do nhóm biên soạn từ thông tin sản phẩm.';
                foreach ($metadata['goi_y_bien_soan'] as $key => $value) {
                    $lines[] = $key.': '.$value.'.';
                }
            }
        }

        return new KnowledgeDocument($code, 'san_pham', $product->ten_san_pham,
            implode("\n", $lines), $metadata['danh_muc'].' '.$metadata['thuong_hieu'], (string) $product->getKey(),
            '/san-pham/'.$product->duong_dan_tinh, expires: $metadata['tai_lieu']['het_hieu_luc'] ?? null, metadata: $metadata);
    }

    private function metadata(string $code, Product $product, array $lines, array $specs, bool $forEvidence): array
    {
        $slug = $product->duong_dan_tinh;
        $demo = array_key_exists($slug, $this->showroom->read()) || DB::table('mo_hinh_3d_san_pham')
            ->where('ma_san_pham', $product->getKey())->where('duong_dan_glb', 'like', 'models/showroom/%')
            ->when(DB::transactionLevel() > 0, fn ($query) => $query->sharedLock())->value('ma_mo_hinh') !== null;
        $meta = [
            'schema' => 1, 'ngon_ngu' => 'vi',
            'nguon_goc' => $demo ? 'minh_hoa' : 'danh_muc',
            'slug' => $slug, 'ten_san_pham' => KnowledgeText::clean($product->ten_san_pham, 255),
            'thuong_hieu' => KnowledgeText::clean($product->brand->ten_thuong_hieu, 100),
            'danh_muc' => KnowledgeText::clean($product->category->ten_danh_muc, 150),
            'thong_so' => $specs,
        ];
        // Dấu đối chiếu dùng được trên máy khác, không phụ thuộc ID tự tăng, giá hoặc tồn.
        $stamp = hash('sha256', json_encode([$code, KnowledgeDocument::canonical($meta), $lines], JSON_THROW_ON_ERROR));
        $evidence = $this->references->resolve($code, $product->brand->duong_dan_tinh, $stamp, $demo, $forEvidence);

        return $meta + $evidence + [
            'xac_minh' => $demo ? 'minh_hoa' : ($evidence['tai_lieu'] ? 'da_doi_chieu' : 'cho_doi_chieu'),
        ];
    }

    private function variants(Product $product): Collection
    {
        if (! $product->relationLoaded('variants')) {
            $product->setRelation('variants', $product->variants()->where('trang_thai_ban', true)
                ->get(['ma_bien_the', 'ma_san_pham', 'kich_thuoc_khung', 'kich_thuoc_banh']));
        }

        return $product->variants;
    }

    private function chart(string $code, Product $product, mixed $ranges, ?string $expires, bool $forEvidence): KnowledgeDocument
    {
        if (! is_array($ranges) || ! array_is_list($ranges) || count($ranges) < 1 || count($ranges) > 20) {
            throw new InvalidArgumentException('Bảng cỡ cần 1 đến 20 khoảng chiều cao.');
        }
        $frames = $this->variants($product)->pluck('kich_thuoc_khung')->all();
        $sizes = [];
        $rows = ['Chiều cao người đi xe tính bằng cm, bao gồm cả hai đầu mỗi khoảng.'];
        foreach ($ranges as $range) {
            $frame = $range['khung'] ?? null;
            $from = $range['tu'] ?? null;
            $to = $range['den'] ?? null;
            if (! is_array($range) || count($range) !== 3 || ! is_string($frame)
                || ! preg_match('~\A[A-Z0-9][A-Z0-9./ -]{0,14}\z~', $frame)
                || ! in_array($frame, $frames, true) || isset($sizes[$frame])
                || ! is_int($from) || ! is_int($to) || $from < 1 || $to < $from || $to > 300) {
                throw new InvalidArgumentException('Cỡ khung trùng, sai mẫu hoặc khoảng chiều cao không hợp lệ.');
            }
            foreach ($sizes as $previous) {
                if ($previous['tu'] === $from && $previous['den'] === $to) {
                    throw new InvalidArgumentException('Hai khung có khoảng chiều cao giống hệt nhau. Cần đối chiếu bảng cỡ.');
                }
                $order = self::compareFrames($frame, $previous['khung']);
                if ($order !== null && ($order === 0 || $order * ($from - $previous['tu']) < 0
                    || $order * ($to - $previous['den']) < 0)) {
                    throw new InvalidArgumentException('Thứ tự cỡ khung và khoảng chiều cao mâu thuẫn. Kiểm tra lại bảng hãng.');
                }
            }
            $sizes[$frame] = ['khung' => $frame, 'tu' => $from, 'den' => $to];
            $rows[] = "Khung $frame từ $from đến $to cm.";
        }

        // Đổi cấu hình mẫu xe cũng cần kiểm lại cỡ, kể cả khi tên và slug giữ nguyên.
        $model = $this->product(KnowledgeCode::product($product->duong_dan_tinh), $product, $forEvidence);
        $metadata = $this->metadata($code, $product, [...$rows, $model->metadata['dau_tu_lieu']], [], $forEvidence);
        $edition = $metadata['tai_lieu'];
        foreach ([$edition['het_hieu_luc'] ?? null, $model->expires] as $referenceExpiry) {
            if ($referenceExpiry && (! $expires || $referenceExpiry < $expires)) {
                $expires = $referenceExpiry;
            }
        }
        if ($edition && isset($model->metadata['tai_lieu']['thong_so_hang'])) {
            $label = str_replace(', đời ', ' đời ', SourceReferences::label($edition));
            $rows[] = "Chỉ tham khảo bản $label, các cỡ khung trong danh mục. Nếu giao hai cỡ, hãy thử cả hai.";
            if (array_diff($frames, array_keys($sizes))) {
                $rows[] = 'Bảng chưa bao phủ hết khung đang bán. Hỏi nhân viên về cỡ chưa có dữ liệu.';
            }
        }

        return new KnowledgeDocument($code, 'bang_co', 'Bảng cỡ '.$product->ten_san_pham,
            implode("\n", $rows), 'chiều cao kích thước khung size', (string) $product->getKey(),
            sizes: array_values($sizes), expires: $expires, metadata: $metadata);
    }

    /** Chỉ so sánh cùng thang cỡ, không suy ra khoảng chiều cao. Chấp nhận khoảng giao nhau. */
    private static function compareFrames(string $a, string $b): ?int
    {
        $letters = ['XXS' => 0, 'XS' => 1, 'S' => 2, 'M' => 3, 'ML' => 4, 'M/L' => 4, 'L' => 5, 'XL' => 6, 'XXL' => 7];
        if (isset($letters[$a], $letters[$b])) {
            return $letters[$a] <=> $letters[$b];
        }

        return is_numeric($a) && is_numeric($b) ? $a <=> $b : null;
    }
}
