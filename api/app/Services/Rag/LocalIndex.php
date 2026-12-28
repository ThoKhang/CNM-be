<?php

namespace App\Services\Rag;

use InvalidArgumentException;
use Normalizer;

/**
 * Chỉ mục từ vựng cục bộ. Không gửi dữ liệu ra mạng, không trộn với vector của nhà cung cấp AI.
 */
final class LocalIndex
{
    public const MODEL = 'vi-word-bigram-v1';

    public static function normalize(string $text): string
    {
        $decomposed = Normalizer::normalize(mb_strtolower($text), Normalizer::FORM_D);
        if ($decomposed === false) {
            throw new InvalidArgumentException('Cần văn bản UTF-8.');
        }

        $plain = preg_replace('/\p{Mn}+/u', '', str_replace('đ', 'd', $decomposed));

        return trim(preg_replace('/[^\pL\pN]+/u', ' ', $plain));
    }

    /** @return list<string> */
    public static function terms(string $normalized): array
    {
        $normalized = preg_replace('/\b(?:phu hop|thich hop|goi y|tu van|lam sao|the nao|bao gio|giup minh)\b/', ' ', $normalized);

        return array_values(array_diff(explode(' ', $normalized), [
            '', 'a', 'ad', 'ban', 'bi', 'cac', 'can', 'cho', 'co', 'cua', 'da', 'dang',
            'de', 'do', 'duoc', 'gi', 'giup', 'hay', 'hoi', 'khong', 'la', 'lam', 'loai', 'ma',
            'minh', 'mot', 'muon', 'nao', 'nay', 'nen', 'nhu', 'o', 'phai', 'sao', 'shop',
            'the', 'thi', 'toi', 'tu', 'va', 've', 'voi', 'xin', 'khi', 'xe', 'dap', 'nhe', 'nha',
        ]));
    }

    /** Vector đếm từ và cặp từ liền nhau bằng feature hashing, chuẩn hóa L2. */
    public static function vector(string $normalized): array
    {
        $tokens = explode(' ', $normalized);
        $v = array_fill(0, 1536, 0);
        foreach ($tokens as $i => $term) {
            if ($term === '') {
                continue;
            }
            $v[crc32($term) % 1536]++;
            if ($i > 0) {
                $v[crc32($tokens[$i - 1].' '.$term) % 1536]++;
            }
        }
        $norm = sqrt(array_sum(array_map(fn ($n) => $n * $n, $v)));
        if ($norm == 0) {
            throw new InvalidArgumentException('Không có từ để lập chỉ mục.');
        }
        foreach ($v as $i => $n) {
            if ($n) {
                $v[$i] = $n / $norm;
            }
        }

        return $v;
    }

    public static function matches(array $stored, string $normalized): bool
    {
        if (count($stored) !== 1536 || ! array_is_list($stored)) {
            return false;
        }
        // MySQL JSON có thể làm tròn vài chữ số cuối khi đọc lại số thực.
        foreach (self::vector($normalized) as $i => $expected) {
            $n = $stored[$i];
            if ((! is_int($n) && ! is_float($n)) || ! is_finite($n) || abs($expected - $n) > 1e-12) {
                return false;
            }
        }

        return true;
    }
}
