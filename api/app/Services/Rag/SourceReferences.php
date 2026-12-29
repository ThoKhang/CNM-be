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
        'lezyne' => 'ride.lezyne.com',
    ];

    /** Trường bắt buộc theo nhóm. Phụ kiện không dùng cỡ bánh và khung của xe. */
    private const ACCESSORIES = [
        'camelbak' => ['Dung tích', 'Chất liệu', 'Khối lượng', 'Kích thước bình', 'Nắp bình', 'Tương thích'],
        'giro' => ['Chất liệu', 'Hệ chỉnh', 'Kết cấu'],
        'den' => ['Vị trí', 'Độ sáng tối đa', 'Dung lượng pin', 'Cổng sạc', 'Kháng nước', 'Kết cấu'],
        'bom' => ['Áp suất tối đa', 'Tương thích', 'Đầu bơm', 'Đồng hồ', 'Chất liệu'],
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
        $keys = ['ma_nguon', 'url', 'thi_truong', 'ngay_xac_minh', 'dau_tu_lieu'];
        $url = $row['url'] ?? null;
        if (array_diff($keys, array_keys($row)) || array_diff(array_keys($row), [...$keys, 'het_hieu_luc', 'thong_so_hang', 'nam_mau', 'ma_hang', 'url_bo_sung', 'goi_y_bien_soan'])
            || ! is_string($url) || strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL)
            || ! preg_match('~\Ahttps://'.($brand === 'lezyne' ? '' : '(?:www\.)?').preg_quote($domain, '~').'/[a-zA-Z0-9_./%+-]+\z~', $url)
            || ! self::validPath(parse_url($url, PHP_URL_PATH))
            || ! is_string($row['thi_truong']) || ! preg_match('/\A(?:[A-Z]{2}|INT)\z/', $row['thi_truong'])
            || ($row['thi_truong'] === 'INT' && $brand !== 'cannondale')) {
            throw new InvalidArgumentException('Thiếu thông tin tham chiếu, sai URL hãng, thị trường hoặc năm mẫu.');
        }
        $identity = self::identity($brand, $row);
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
        if ($other && (($other['nam_mau'] ?? null) !== ($row['nam_mau'] ?? null)
            || ($other['ma_hang'] ?? null) !== ($row['ma_hang'] ?? null)
            || ($brand === 'cannondale' && ($other['url_bo_sung'] ?? null) !== $row['url_bo_sung'])
            || ($other['thi_truong'] ?? null) !== $row['thi_truong'])) {
            throw new InvalidArgumentException('Phiên bản hoặc thị trường của bảng cỡ khác sản phẩm.');
        }

        $reference = $identity + [
            'loai' => 'hang', 'url' => $url, 'thi_truong' => $row['thi_truong'],
            'ngay_xac_minh' => $date, 'het_hieu_luc' => $expires,
        ];
        if (array_key_exists('thong_so_hang', $row)) {
            if (! str_starts_with($code, 'sp-')) {
                throw new InvalidArgumentException('Chỉ khai báo thông số hãng trên hồ sơ sản phẩm.');
            }
            $reference['thong_so_hang'] = self::specifications($row['thong_so_hang'], $brand);
        }
        // Bảng cỡ thuộc cùng trang thông số. Không ghép trang khác chỉ vì trùng năm và thị trường.
        if (isset($reference['thong_so_hang']) || isset($other['thong_so_hang']) || isset($identity['ma_hang']) || isset($identity['url_bo_sung'])) {
            if ($other && ($other['url'] ?? null) !== $url) {
                throw new InvalidArgumentException('Trang hãng của bảng cỡ khác trang thông số sản phẩm.');
            }
            $path = parse_url($url, PHP_URL_PATH);
            if (! isset($identity['ma_hang']) && (! str_starts_with($path, '/'.strtolower($row['thi_truong']).'/')
                || (preg_match('/-(20\d\d)$/D', $path, $year) && (int) $year[1] !== $row['nam_mau']))) {
                throw new InvalidArgumentException('Đường dẫn của hồ sơ khác thị trường hoặc năm mẫu.');
            }
            $fingerprint = hash('sha256', json_encode([$fingerprint, KnowledgeDocument::canonical($reference)], JSON_THROW_ON_ERROR));
        }
        $advice = [];
        if (array_key_exists('goi_y_bien_soan', $row)) {
            $notes = $row['goi_y_bien_soan'];
            if (! in_array($brand, ['camelbak', 'giro', 'lezyne'], true) || ! is_array($notes)
                || count($notes) !== 2 || ! isset($notes['Cách chọn'], $notes['Cách dùng'])) {
                throw new InvalidArgumentException('Gợi ý cần có cách chọn và cách dùng cho đúng phụ kiện.');
            }
            foreach (['Cách chọn', 'Cách dùng'] as $key) {
                $value = KnowledgeText::clean($notes[$key], 180);
                if (str_contains($value, "\n")) {
                    throw new InvalidArgumentException('Mỗi gợi ý cần nằm trên một dòng.');
                }
                $advice[$key] = $value;
            }
            $fingerprint = hash('sha256', json_encode([$fingerprint, $advice], JSON_THROW_ON_ERROR));
        }
        if (! $forEvidence && (! is_string($row['dau_tu_lieu']) || ! hash_equals($fingerprint, $row['dau_tu_lieu']))) {
            throw new InvalidArgumentException('Nội dung đã đổi. Cần đối chiếu lại tài liệu trước khi nhập.');
        }

        return ['dau_tu_lieu' => $fingerprint, 'tai_lieu' => $forEvidence ? null : $reference]
            + ($advice && ! $forEvidence ? ['goi_y_bien_soan' => $advice] : []);
    }

    /** Năm chỉ có khi hãng ghi rõ. Mã trang hãng không phải SKU, không dùng năm truy cập thay năm mẫu. */
    private static function identity(string $brand, array $row): array
    {
        $id = $row['ma_hang'] ?? null;
        $year = $row['nam_mau'] ?? null;
        $market = $row['thi_truong'];
        $path = parse_url($row['url'], PHP_URL_PATH);
        $chart = str_starts_with($row['ma_nguon'], 'co-');
        $accessory = in_array($brand, ['giro', 'camelbak', 'lezyne'], true);
        $byCode = $accessory || in_array($brand, ['trek', 'cannondale'], true);
        $needsYear = ! $accessory && $brand !== 'trek';
        if (array_key_exists('nam_mau', $row) !== $needsYear
            || (array_key_exists('nam_mau', $row) && (! is_int($year) || $year < 1900 || $year > now('UTC')->year + 1))
            || ($brand === 'cannondale' && ! isset($row['url_bo_sung']))
            || array_key_exists('ma_hang', $row) !== $byCode
            || ($byCode && (! is_string($id) || (! $chart && ! isset($row['thong_so_hang'])) || ! isset($row['het_hieu_luc'])))) {
            throw new InvalidArgumentException('Sai định danh, năm hoặc thiếu cấu hình có hạn đối chiếu.');
        }
        $valid = match ($brand) {
            'trek' => in_array($market, ['US', 'GB', 'PL'], true)
                && str_starts_with($path, '/'.strtolower($market).'/'.($market === 'PL' ? 'pl' : 'en').'_'.$market.'/bikes/')
                && preg_match('/^\d{7}$/D', $id) && str_ends_with($path, '/'.$id.'/'),
            'cannondale' => preg_match('/^C[A-Z0-9]{6}$/D', $id) && match ($market) {
                'US' => str_starts_with($path, '/en-us/bikes/'),
                'INT' => str_starts_with($path, '/en/bikes/'),
                default => false,
            },
            'giro', 'camelbak' => preg_match($brand === 'giro' ? '/^\d{18}$/D' : '/^CB-\d{4}$/D', $id)
                && str_starts_with($path, '/product/') && str_ends_with($path, '/'.$id.'.html'),
            'lezyne' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $id) && $path === '/products/'.$id,
            default => true,
        };
        if (! $valid || ($accessory && ($chart || $market !== 'US'))) {
            throw new InvalidArgumentException('Mã hãng, thị trường hoặc loại sản phẩm không khớp đường dẫn.');
        }
        if (array_key_exists('url_bo_sung', $row)) {
            $extra = $row['url_bo_sung'];
            $pattern = match ($brand) {
                'specialized' => '~^https://(?:resources\.specialized\.com/image/[A-Za-z0-9-]+|media\.specialized\.com/size-charts/all-size-charts_[0-9_]+\.json)$~D',
                'cannondale' => '~^https://www\.cannondale\.com/'.($market === 'US' ? 'en-us' : 'en').'/api/products/\d{4}-(?:COLL)?'.$year.'$~D',
                default => null,
            };
            if (! $pattern || ! is_string($extra) || strlen($extra) > 500 || ! preg_match($pattern, $extra)
                || ($brand !== 'cannondale' && ! $chart)) {
                throw new InvalidArgumentException('Sai đường dẫn dữ liệu bổ sung của hãng.');
            }
        }

        return array_intersect_key($row, array_flip(['nam_mau', 'ma_hang', 'url_bo_sung']));
    }

    public static function label(array $reference): string
    {
        $label = $reference['thi_truong'] === 'INT' ? 'quốc tế (không chỉ định quốc gia)' : $reference['thi_truong'];
        if (isset($reference['nam_mau'])) {
            return $label.', đời '.$reference['nam_mau'];
        }

        // Mã dài chỉ hiện ở metadata, tránh đưa chuỗi số dài vào văn bản.
        return $label.', chưa xác định năm mẫu';
    }

    private static function specifications(mixed $specs, string $brand): array
    {
        $fields = ['Khung', 'Cỡ bánh', 'Phuộc', 'Giảm xóc sau', 'Tay đề', 'Líp', 'Phanh', 'Lốp', 'Tay lái', 'Cọc yên'];
        $group = $brand === 'lezyne' ? (isset($specs['Vị trí']) ? 'den' : 'bom') : $brand;
        if (isset(self::ACCESSORIES[$group])) {
            $required = self::ACCESSORIES[$group];
            $fields = $group === 'giro' ? [...$required, 'Khối lượng'] : $required;
            if (! is_array($specs) || array_diff($required, array_keys($specs)) || array_diff(array_keys($specs), $fields)) {
                throw new InvalidArgumentException('Thiếu hoặc sai trường thông số phụ kiện.');
            }
        } elseif (! is_array($specs) || array_diff(array_keys($specs), $fields)
            || ! isset($specs['Khung']) || ! in_array($specs['Cỡ bánh'] ?? null, ['700C', '27.5', '29'], true)) {
            throw new InvalidArgumentException('Thông số hãng thiếu khung, sai cỡ bánh hoặc có trường ngoài danh sách.');
        }
        $clean = [];
        $units = ['Độ sáng tối đa' => 'lm', 'Dung lượng pin' => 'mAh', 'Áp suất tối đa' => 'psi', 'Dung tích' => 'oz'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $specs)) {
                $value = KnowledgeText::clean($specs[$field], 120);
                if (str_contains($value, "\n")) {
                    throw new InvalidArgumentException('Mỗi thông số chỉ gồm một dòng.');
                }
                if (isset($units[$field]) && ! preg_match('/^[1-9]\d{0,4} '.$units[$field].'$/D', $value)) {
                    throw new InvalidArgumentException("Cần số dương và đúng đơn vị cho $field.");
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
