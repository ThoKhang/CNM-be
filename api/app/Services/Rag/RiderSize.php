<?php

namespace App\Services\Rag;

/** Một chiều cao người lái. Giữ nguyên phần lẻ và nhãn khách hỏi để kiểm riêng với bảng của mẫu xe. */
final readonly class RiderSize
{
    private const HEIGHT = '/(?<![\pL\d.,+\-−–])(?:
        (?<cm>[12]\d{2}(?:[.,]\d)?)\s*cm
        |(?<m>[12])(?:\s*(?:m|mét|met)\s*(?<tail>\d{1,2})|[.,](?<decimal>\d{1,2})\s*(?:mét|met|m))
    )(?![\pL\d]|[.,]\d)/iux';

    private const FRAME = '~\b(?:size|co|khung|kich thuoc)\s+(ml|xxs|xs|s|m|l|xl|xxl|[3-7]\d)\b~';

    private function __construct(
        public float $height,
        public string $remaining,
        public ?string $frame,
    ) {}

    public static function mentionsMeasurement(string $query): bool
    {
        return (bool) preg_match('/\d\s*(?:cm\b|m(?:\d|\b|ét|et))/iu', $query);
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
        if (! preg_match('/\b(?:cao|khung|co xe|co nao|chon co|di co|mua co|size|kich thuoc|co [sml])\b/', $text)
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
