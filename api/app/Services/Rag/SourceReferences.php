<?php

namespace App\Services\Rag;

use DateTimeImmutable;
use InvalidArgumentException;

/** Hồ sơ do người biên tập kiểm tra ngoại tuyến. Không tải URL và không tự xác nhận nội dung của hãng. */
final class SourceReferences
{
    private const DOMAINS = [
        'giant' => 'giant-bicycles.com',
        'trek' => 'trekbikes.com',
        'specialized' => 'specialized.com',
        'cannondale' => 'cannondale.com',
        'camelbak' => 'camelbak.com',
        'giro' => 'giro.com',
        'lezyne' => 'lezyne.com',
    ];

    private readonly KnowledgeFile $file;

    public function __construct(?string $file = null)
    {
        $this->file = new KnowledgeFile($file ?? resource_path('rag/references.json'));
    }

    /** @return array<string, array> */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->file->read() as $row) {
            $code = $row['ma_nguon'] ?? null;
            if (! is_string($code) || ! KnowledgeCode::valid($code) || ! in_array(substr($code, 0, 3), ['sp-', 'co-'], true)
                || isset($entries[$code])) {
                throw new InvalidArgumentException('Mã tham chiếu không hợp lệ hoặc bị trùng.');
            }
            $entries[$code] = $row;
        }

        return $entries;
    }

    /** Tính dấu cho cả cấu hình hãng. Đọc một lần để dấu và nội dung luôn thuộc cùng bản tệp. */
    public function resolve(string $code, string $brand, string $fingerprint, bool $demo, bool $forEvidence): array
    {
        $entries = $this->entries();
        $row = $entries[$code] ?? null;
        if (! $row) {
            return ['dau_tu_lieu' => $fingerprint, 'tai_lieu' => null];
        }
        $domain = self::DOMAINS[$brand] ?? null;
        if ($demo || ! $domain) {
            throw new InvalidArgumentException('Mẫu minh họa hoặc hãng chưa được cấu hình tài liệu.');
        }
        $keys = ['ma_nguon', 'url', 'nam_mau', 'thi_truong', 'ngay_xac_minh', 'dau_tu_lieu'];
        $url = $row['url'] ?? null;
        if (array_diff($keys, array_keys($row)) || array_diff(array_keys($row), [...$keys, 'het_hieu_luc', 'thong_so_hang'])
            || ! is_string($url) || strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL)
            || ! preg_match('~\Ahttps://(?:www\.)?'.preg_quote($domain, '~').'/[a-zA-Z0-9_./%+-]+\z~', $url)
            || ! self::validPath(parse_url($url, PHP_URL_PATH))
            || ! is_string($row['thi_truong']) || ! preg_match('/\A[A-Z]{2}\z/', $row['thi_truong'])
            || ! is_int($row['nam_mau']) || $row['nam_mau'] < 1900 || $row['nam_mau'] > now('UTC')->year + 1) {
            throw new InvalidArgumentException('Thiếu thông tin tham chiếu, sai URL hãng, thị trường hoặc năm mẫu.');
        }
        $date = $row['ngay_xac_minh'];
        if (! is_string($date) || ! preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}\z/', $date)
            || ! ($verified = DateTimeImmutable::createFromFormat('!Y-m-d', $date)) || $verified->format('Y-m-d') !== $date
            || $date > now('UTC')->toDateString()) {
            throw new InvalidArgumentException('Ngày xác minh không hợp lệ hoặc ở tương lai.');
        }
        $expires = self::expiry($row['het_hieu_luc'] ?? null);
        if ($expires && $expires <= "$date 00:00:00") {
            throw new InvalidArgumentException('Hạn tài liệu phải sau ngày xác minh.');
        }
        $other = $entries[(str_starts_with($code, 'co-') ? 'sp-' : 'co-').substr($code, 3)] ?? null;
        if ($other && (($other['nam_mau'] ?? null) !== $row['nam_mau'] || ($other['thi_truong'] ?? null) !== $row['thi_truong'])) {
            throw new InvalidArgumentException('Năm mẫu hoặc thị trường của bảng cỡ khác sản phẩm.');
        }

        $reference = [
            'loai' => 'hang', 'url' => $url, 'nam_mau' => $row['nam_mau'], 'thi_truong' => $row['thi_truong'],
            'ngay_xac_minh' => $date, 'het_hieu_luc' => $expires,
        ];
        if (array_key_exists('thong_so_hang', $row)) {
            if (! str_starts_with($code, 'sp-')) {
                throw new InvalidArgumentException('Chỉ khai báo thông số hãng trên hồ sơ sản phẩm.');
            }
            $reference['thong_so_hang'] = self::specifications($row['thong_so_hang']);
        }
        // Bảng cỡ thuộc cùng trang thông số. Không ghép trang khác chỉ vì trùng năm và thị trường.
        if (isset($reference['thong_so_hang']) || isset($other['thong_so_hang'])) {
            if ($other && ($other['url'] ?? null) !== $url) {
                throw new InvalidArgumentException('Trang hãng của bảng cỡ khác trang thông số sản phẩm.');
            }
            $path = parse_url($url, PHP_URL_PATH);
            if (! str_starts_with($path, '/'.strtolower($row['thi_truong']).'/')
                || (preg_match('/-(20\d\d)$/D', $path, $year) && (int) $year[1] !== $row['nam_mau'])) {
                throw new InvalidArgumentException('Đường dẫn của hồ sơ khác thị trường hoặc năm mẫu.');
            }
            $fingerprint = hash('sha256', json_encode([$fingerprint, KnowledgeDocument::canonical($reference)], JSON_THROW_ON_ERROR));
        }
        if (! $forEvidence && (! is_string($row['dau_tu_lieu']) || ! hash_equals($fingerprint, $row['dau_tu_lieu']))) {
            throw new InvalidArgumentException('Nội dung đã đổi. Cần đối chiếu lại tài liệu trước khi nhập.');
        }

        return ['dau_tu_lieu' => $fingerprint, 'tai_lieu' => $forEvidence ? null : $reference];
    }

    private static function specifications(mixed $specs): array
    {
        $fields = ['Khung', 'Cỡ bánh', 'Phuộc', 'Giảm xóc sau', 'Tay đề', 'Líp', 'Phanh', 'Lốp', 'Tay lái', 'Cọc yên'];
        if (! is_array($specs) || array_diff(array_keys($specs), $fields)
            || ! isset($specs['Khung']) || ! in_array($specs['Cỡ bánh'] ?? null, ['700C', '27.5', '29'], true)) {
            throw new InvalidArgumentException('Thông số hãng thiếu khung, sai cỡ bánh hoặc có trường ngoài danh sách.');
        }
        $clean = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $specs)) {
                $value = KnowledgeText::clean($specs[$field], 120);
                if (str_contains($value, "\n")) {
                    throw new InvalidArgumentException('Mỗi thông số chỉ gồm một dòng.');
                }
                $clean[$field] = $value;
            }
        }

        return $clean;
    }

    private static function validPath(string $path): bool
    {
        $decoded = rawurldecode($path);

        return ! preg_match('/%(?![0-9a-f]{2})/i', $path)
            && mb_check_encoding($decoded, 'UTF-8')
            && preg_match('/[\pL\pN]/u', $decoded)
            && ! preg_match('~(?:^|/)\.{1,2}(?:/|$)|[?#%\\\\\p{Cc}\p{Cf}]~u', $decoded);
    }

    public static function expiry(mixed $value): ?string
    {
        if ($value !== null && (! is_string($value) || ! preg_match('/\A[1-9]\d{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $value)
            || ! ($date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value))
            || $date->format('Y-m-d H:i:s') !== $value)) {
            throw new InvalidArgumentException('Hạn dùng cần đúng định dạng UTC Y-m-d H:i:s.');
        }

        return $value;
    }
}
