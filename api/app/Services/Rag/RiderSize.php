<?php

namespace App\Services\Rag;

use InvalidArgumentException;
use Normalizer;

/** Một chiều cao người lái. Giữ nguyên phần lẻ và nhãn khách hỏi để kiểm riêng với bảng của mẫu xe. */
final readonly class RiderSize
{
    private const HEIGHT = '/(?<![\pL\d.,+\-−–])(?:
        (?<cm>[12]\d{2}(?:[.,]\d)?)\s*cm
        |(?<m>[12])(?:\s*(?:m|mét|met)\s*(?<tail>\d{1,2})|[.,](?<decimal>\d{1,2})\s*(?:mét|met|m))
    )(?![\pL\d]|[.,]\d)/iux';

    // Chỉ nhận nhãn đứng riêng khi nó đi liền câu hỏi về độ vừa. Không lấy
    // số hiệu của xe, như 29 trong Rockhopper Sport 29, làm cỡ khung.
    private const FRAME = '~\b(?|(?:size|co|khung|kich thuoc)\s+(ml|xxs|xs|s|m|l|xl|xxl|[3-7]\d)|(ml|xxs|xs|s|m|l|xl|xxl)(?= (?:co )?(?:vua|phu hop|hop khong)\b))\b~';

    private const DIGITS = ['khong' => 0, 'mot' => 1, 'hai' => 2, 'ba' => 3, 'bon' => 4,
        'tu' => 4, 'nam' => 5, 'lam' => 5, 'sau' => 6, 'bay' => 7, 'tam' => 8, 'chin' => 9];

    private function __construct(
        public float $height,
        public string $remaining,
        public ?string $frame,
    ) {}

    public static function mentionsMeasurement(string $query): bool
    {
        return (bool) preg_match('/\d\s*(?:cm\b|m(?:\d|\b|ét|et))/iu', $query);
    }

    /** Dùng chung cho tra bảng cỡ và lọc SKU. Giữ dấu, dấu thập phân và M/L ở phần còn lại. */
    public static function spokenHeight(string $query): string
    {
        $query = Normalizer::normalize($query);
        if (! preg_match('/(?:\b|(?<=\d))m[eé]t/iu', $query)) {
            return $query;
        }
        $digit = 'kh[oô]ng|m[oộố]t|hai|ba|b[oố]n|t[uư]|n[aă]m|l[aă]m|s[aá]u|b[aả]y|t[aá]m|ch[ií]n';
        $prefix = '(?<![\pL\d.,+\-−–])(?:(?:m[oộ]t|1)\s*)?m[eé]t';
        // “Tư vấn”, “từ 7 triệu” và “năm 2024” không phải hàng đơn vị của số đo.
        $otherPhrase = 't[uư]\s+(?:v[aấ]n\b|\d)|n[aă]m\s+(?:(?:19|20)\d\d|nay)\b';
        $pattern = '~'.$prefix.'\s+('.$digit.')(?:\s+m(?:uoi|ươi))?(?:\s+(?!'.$otherPhrase.')('.$digit.'))?\b~iu';
        $invalid = 'Bạn ghi một chiều cao theo cm, ví dụ 165 cm nhé.';
        $plain = LocalIndex::normalize($query);
        if (preg_match('/\b(?:hai|ba|[2-9])\s*met (?:hai|ba|bon|nam|sau|bay|tam|chin)\b/', $plain)) {
            throw new InvalidArgumentException($invalid);
        }
        $query = preg_replace_callback($pattern, static function ($parts) use ($invalid) {
            $first = LocalIndex::normalize($parts[1]);
            $tens = self::DIGITS[$first];
            if ($tens < 2 || in_array($first, ['lam', 'tu'], true)) {
                throw new InvalidArgumentException($invalid);
            }
            $cm = 100 + 10 * $tens + (isset($parts[2]) ? self::DIGITS[LocalIndex::normalize($parts[2])] : 0);

            return "$cm cm";
        }, $query);
        $query = preg_replace('/\b2\s*m[eé]t\s*(\d{1,2})\b/iu', '2m$1', $query);
        $query = preg_replace('~'.$prefix.'\s*(\d{1,2})\b~iu', '1m$1', $query);
        if (preg_match('/\b(?:cm|1m\d{1,2})\s+(?:trieu|tr|dong|nghin|ngan(?! sach)|cu|vnd|muoi|mot|hai|ba|bon|nam(?! (?:(?:19|20)\d\d|nay))|sau|bay|tam|chin)\b/', LocalIndex::normalize($query))) {
            throw new InvalidArgumentException($invalid);
        }

        return $query;
    }

    public static function extractHeight(string &$query): ?float
    {
        if (preg_match_all(self::HEIGHT, $query, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) !== 1
            || preg_match('/[+\-−–]\s*$/u', substr($query, 0, $matches[0][0][1]))) {
            return null;
        }
        $value = array_map(fn ($part) => $part[0], $matches[0]);
        $query = preg_replace(self::HEIGHT, ' ', $query);

        return $value['cm'] !== ''
            ? (float) str_replace(',', '.', $value['cm'])
            : 100 * (int) $value['m'] + (int) str_pad($value['decimal'] ?? $value['tail'], 2, '0');
    }

    public static function parse(string $query): ?self
    {
        $rest = $query;
        $height = self::extractHeight($rest);
        if (! $height || preg_match('/[+\-−–]\s+\d/u', $query)
            || preg_match('/\b(?:chieu cao khung|cao khung xe|khung(?: xe)? cao|chieu cao yen|do cao yen)\b/', LocalIndex::normalize($query))) {
            return null;
        }
        // Một cân nặng rõ đơn vị không tham gia phép tra chiều cao.
        $rest = preg_replace('/(?<![\pL\d.,])(?:nặng\s*)?\d{2,3}(?:[.,]\d)?\s*kg\b/iu', ' ', $rest, 1);
        // Giữ nhãn M/L liền nhau để không hiểu “M, L” là một cỡ duy nhất.
        $text = LocalIndex::normalize(preg_replace('~\bm\s*/\s*l\b~iu', 'ML', $rest));
        if (! preg_match('/\b(?:cao|khung|bang co|co xe|co nao|chon co|di co|mua co|size|kich thuoc|co [sml])\b/', $text)
            || preg_match('/\b(?:can nang|banh|vong dau|yen|chieu dai|chieu rong|chan trong)\b/', $text)) {
            return null;
        }

        if (preg_match_all(self::FRAME, $text, $frames) > 1) {
            return null;
        }
        $frame = $frames[1][0] ?? null;
        if ($frame !== null) {
            $frame = $frame === 'ml' ? 'M/L' : strtoupper($frame);
            $text = preg_replace(self::FRAME, ' ', $text);
        }

        return new self($height, $text, $frame);
    }

    /** Không loại cỡ còn lại khi chiều cao nằm ở phần giao của hai khoảng. */
    public function describe(array $match): array
    {
        $ranges = $match['khoang_phu_hop'];
        $answer = $match['nguon'] + ['khoang_phu_hop' => $ranges];
        if ($this->frame === null) {
            return $answer;
        }
        $in = fn (array $rows) => array_any($rows, fn ($row) => str_replace('/', '', $row['khung']) === str_replace('/', '', $this->frame));

        return $answer + [
            'khung_hoi' => $this->frame,
            'ket_qua_khung_hoi' => match (true) {
                $in($ranges) => 'phu_hop',
                $in($answer['du_lieu_co']['khoang']) => 'ngoai_khoang',
                default => 'khong_co_du_lieu',
            },
        ];
    }
}
