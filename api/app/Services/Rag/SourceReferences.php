<?php

namespace App\Services\Rag;

use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;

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

    public function __construct(private readonly ?string $file = null) {}

    /** @return array<string, array> */
    public function entries(): array
    {
        $path = $this->file ?? resource_path('rag/references.json');
        if (! is_file($path) || filesize($path) > 1024 * 1024) {
            throw new InvalidArgumentException('Thiếu references.json hoặc tệp vượt 1 MiB.');
        }
        try {
            $json = file_get_contents($path);
            $data = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('references.json không phải JSON hợp lệ.');
        }
        if (! str_starts_with(ltrim($json), '[') || ! is_array($data) || ! array_is_list($data)) {
            throw new InvalidArgumentException('Cần danh sách tài liệu tham khảo.');
        }
        $entries = [];
        foreach ($data as $row) {
            $code = $row['ma_nguon'] ?? null;
            if (! is_string($code) || ! KnowledgeCode::valid($code) || ! in_array(substr($code, 0, 3), ['sp-', 'co-'], true)
                || isset($entries[$code])) {
                throw new InvalidArgumentException('Mã tham chiếu không hợp lệ hoặc bị trùng.');
            }
            $entries[$code] = $row;
        }

        return $entries;
    }

    public function forProduct(string $code, string $brand, string $fingerprint, bool $demo): ?array
    {
        $entries = $this->entries();
        $row = $entries[$code] ?? null;
        if (! $row) {
            return null;
        }
        $domain = self::DOMAINS[$brand] ?? null;
        if ($demo || ! $domain) {
            throw new InvalidArgumentException('Mẫu minh họa hoặc hãng chưa được cấu hình tài liệu.');
        }
        $keys = ['ma_nguon', 'url', 'nam_mau', 'thi_truong', 'ngay_xac_minh', 'dau_tu_lieu'];
        $url = $row['url'] ?? null;
        if (array_diff($keys, array_keys($row)) || array_diff(array_keys($row), [...$keys, 'het_hieu_luc'])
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
        if (! is_string($row['dau_tu_lieu']) || ! hash_equals($fingerprint, $row['dau_tu_lieu'])) {
            throw new InvalidArgumentException('Nội dung đã đổi. Cần đối chiếu lại tài liệu trước khi nhập.');
        }
        $other = $entries[(str_starts_with($code, 'co-') ? 'sp-' : 'co-').substr($code, 3)] ?? null;
        if ($other && (($other['nam_mau'] ?? null) !== $row['nam_mau'] || ($other['thi_truong'] ?? null) !== $row['thi_truong'])) {
            throw new InvalidArgumentException('Năm mẫu hoặc thị trường của bảng cỡ khác sản phẩm.');
        }

        return [
            'loai' => 'hang', 'url' => $url, 'nam_mau' => $row['nam_mau'], 'thi_truong' => $row['thi_truong'],
            'ngay_xac_minh' => $date, 'het_hieu_luc' => $expires,
        ];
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
