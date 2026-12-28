<?php

namespace App\Services\Rag;

use App\Models\Product;
use App\Services\ProductCatalog;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;

final class SourceLibrary
{
    public function __construct(private readonly ProductCatalog $catalog, private readonly ?string $file = null) {}

    /** Chỉ đọc tệp quản lý trong repo và các mẫu đang hiển thị trên cửa hàng. */
    public function codes(): array
    {
        $products = $this->catalog->visible()->orderBy('ma_san_pham')->pluck('duong_dan_tinh');

        return [...array_keys($this->entries()), ...$products->map(fn ($slug) => 'sp-'.$slug)];
    }

    public function get(string $code): KnowledgeDocument
    {
        if (! preg_match('/\A(?:sp|faq|hd|co)-[a-z0-9]+(?:-[a-z0-9]+)*\z/', $code) || strlen($code) > 100) {
            throw new InvalidArgumentException('Mã nguồn không hợp lệ.');
        }
        if (str_starts_with($code, 'sp-')) {
            return $this->product($code, $this->visible(substr($code, 3)));
        }

        $row = $this->entries()[$code] ?? throw new InvalidArgumentException('Mã chưa có trong danh sách nguồn.');
        $expires = $row['het_hieu_luc'] ?? null;
        if ($expires !== null && (! is_string($expires) || ! preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $expires)
            || ! ($date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expires))
            || $date->format('Y-m-d H:i:s') !== $expires || $date->format('Y') < 1000)) {
            throw new InvalidArgumentException('Hạn dùng cần đúng định dạng UTC Y-m-d H:i:s.');
        }

        $chart = str_starts_with($code, 'co-');
        $required = $chart ? ['khoang'] : ['tieu_de', 'tu_khoa', 'noi_dung'];
        if (array_diff($required, array_keys($row)) || array_diff(array_keys($row), [...$required, 'ma_nguon', 'het_hieu_luc'])) {
            throw new InvalidArgumentException('Thiếu trường hoặc có trường ngoài danh sách cho phép.');
        }
        if ($chart) {
            return $this->chart($code, $this->visible(substr($code, 3)), $row['khoang'], $expires);
        }
        foreach ($required as $key) {
            if (! is_string($row[$key])) {
                throw new InvalidArgumentException('Tiêu đề, từ khóa và nội dung phải là chuỗi.');
            }
        }

        return new KnowledgeDocument($code, str_starts_with($code, 'faq-') ? 'faq' : 'huong_dan',
            $row['tieu_de'], $row['noi_dung'], $row['tu_khoa'], expires: $expires);
    }

    private function entries(): array
    {
        $path = $this->file ?? resource_path('rag/sources.json');
        if (! is_file($path) || filesize($path) > 1024 * 1024) {
            throw new InvalidArgumentException('Thiếu sources.json hoặc tệp vượt 1 MiB.');
        }
        try {
            $rows = json_decode(file_get_contents($path), true, 12, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('sources.json không phải JSON hợp lệ.');
        }
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new InvalidArgumentException('Cần danh sách nguồn JSON.');
        }
        $entries = [];
        foreach ($rows as $row) {
            $code = $row['ma_nguon'] ?? null;
            if (! is_string($code) || ! preg_match('/\A(?:faq|hd|co)-[a-z0-9]+(?:-[a-z0-9]+)*\z/', $code)
                || strlen($code) > 100 || isset($entries[$code])) {
                throw new InvalidArgumentException('Mã nguồn bị trùng hoặc không hợp lệ trong sources.json.');
            }
            $entries[$code] = $row;
        }

        return $entries;
    }

    private function visible(string $slug): Product
    {
        $product = $this->catalog->visible()->where('duong_dan_tinh', $slug)->first();
        if (! $product || $product->duong_dan_tinh !== $slug) {
            throw new InvalidArgumentException('Mẫu không tồn tại hoặc đã bị ẩn.');
        }

        return $product;
    }

    private function product(string $code, Product $product): KnowledgeDocument
    {
        $lines = [KnowledgeText::clean($product->mo_ta_chi_tiet, 12000)];
        $specs = (array) $product->thong_so_ky_thuat;
        foreach (['Chất liệu', 'Thiết kế', 'Dung tích', 'Kiểu mũ', 'Vị trí', 'Loại bơm'] as $key) {
            if (isset($specs[$key])) {
                $lines[] = $key.': '.KnowledgeText::clean($specs[$key], 200).'.';
            }
        }
        $category = KnowledgeText::clean($product->category->ten_danh_muc, 150);
        $brand = KnowledgeText::clean($product->brand->ten_thuong_hieu, 100);

        return new KnowledgeDocument($code, 'san_pham', $product->ten_san_pham,
            implode("\n", $lines), "$category $brand", (string) $product->getKey(),
            '/san-pham/'.$product->duong_dan_tinh);
    }

    private function chart(string $code, Product $product, mixed $ranges, ?string $expires): KnowledgeDocument
    {
        if (! is_array($ranges) || ! array_is_list($ranges) || count($ranges) < 1 || count($ranges) > 20) {
            throw new InvalidArgumentException('Bảng cỡ cần 1 đến 20 khoảng chiều cao.');
        }
        $frames = $product->variants()->where('trang_thai_ban', true)->pluck('kich_thuoc_khung')->all();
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
            $sizes[$frame] = ['khung' => $frame, 'tu' => $from, 'den' => $to];
            $rows[] = "Khung $frame từ $from đến $to cm.";
        }

        return new KnowledgeDocument($code, 'bang_co', 'Bảng cỡ '.$product->ten_san_pham,
            implode("\n", $rows), 'chiều cao kích thước khung size', (string) $product->getKey(),
            sizes: array_values($sizes), expires: $expires);
    }
}
