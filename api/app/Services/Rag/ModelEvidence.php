<?php

namespace App\Services\Rag;

/**
 * Chỉ xét hồ sơ đã duyệt. Điểm gần nghĩa không thể thay thế tên mẫu, đời,
 * thị trường, trường dữ liệu hoặc một khoảng chiều cao có thật trong bảng.
 */
final class ModelEvidence
{
    private const MARKETS = [
        'hoa ky' => 'US', 'my' => 'US', 'us' => 'US', 'usa' => 'US', 'canada' => 'CA', 'ca' => 'CA',
        'uk' => 'GB', 'gb' => 'GB', 'anh' => 'GB', 'nhat ban' => 'JP', 'jp' => 'JP',
        'viet nam' => 'VN', 'vn' => 'VN', 'duc' => 'DE', 'de' => 'DE', 'ba lan' => 'PL',
    ];

    public static function normalize(string $text): string
    {
        $text = str_replace('+', ' plus ', $text);
        $text = preg_replace('~\bm\s*/\s*l\b~iu', 'ml', $text);

        $plain = preg_replace('/\b(\d+) oz\b/', '$1oz', LocalIndex::normalize($text));

        return preg_replace('/\b(?:ban thuong )?dung tich (?=\d+oz\b)/', '', $plain);
    }

    /** Kiểm mẫu, đời và thị trường trước khi đối chiếu thông số hoặc bảng cỡ. */
    public static function modelRemainder(string $query, array $meta): ?string
    {
        if (($meta['xac_minh'] ?? null) !== 'da_doi_chieu' || ! isset($meta['slug'], $meta['thuong_hieu'], $meta['tai_lieu'])) {
            return null;
        }
        $text = self::normalize($query);
        $name = self::normalize($meta['slug']);
        $brand = self::normalize($meta['thuong_hieu']);
        $model = str_starts_with($name, $brand.' ') ? substr($name, strlen($brand) + 1) : $name;
        $rest = self::withoutModel($text, $model, $brand);

        return $rest !== null && self::editionMatches($rest, $meta['tai_lieu']) ? $rest : null;
    }

    /** Chỉ trả về mã trường/chứng cứ. Không suy ra trị số từ mô tả gần nghĩa. */
    public static function support(string $query, array $source): ?array
    {
        $meta = $source['metadata'];
        $rest = self::modelRemainder($query, $meta);
        if ($rest === null) {
            return null;
        }
        // “Có khung và phuộc gì” hỏi cấu hình, “cỡ khung” hỏi kích thước.
        $size = RiderSize::mentionsMeasurement($query) || preg_match('/\bcỡ\s+khung\b/iu', $query)
            || preg_match('/\b(?:size(?! banh)|bang co|chon khung|chieu cao|khung nao|tam voc|(?:co|khung) (?:[3-7]\d|x{0,3}[sl]|ml|m))\b/', $rest);
        if ($size) {
            return $source['type'] === 'bang_co' ? self::chart($query, $rest, $source) : null;
        }

        if ($source['type'] !== 'san_pham') {
            return null;
        }
        // Dùng nguyên câu để phân biệt bánh 27,5 với 29 và bơm tay với bơm sàn.
        // Không bỏ qua điều kiện sai rồi lấy thông số của phiên bản khác.
        if (preg_match('/\b(?:bom (?:tay|san)|banh(?: xe)? \d)/', $rest)) {
            $details = ProductQuestion::parse($query, 'san_pham')?->details($meta, $source['body']);
            $verified = ($meta['tai_lieu']['thong_so_hang'] ?? []) + ($meta['thong_so'] ?? []);

            return $details && ! array_diff_assoc($details, $verified) ? array_keys($details) : null;
        }

        return self::specs($rest, $source);
    }

    private static function withoutModel(string $text, string $model, string $brand): ?string
    {
        // Các hậu tố như Advanced, số đời và số hiệu phải giữ nguyên. Chỉ cho phép
        // lỗi lặp hoặc đảo hai chữ ở một từ dài khi tên hãng cũng xuất hiện.
        $aliases = [$model];
        if (str_contains(" $text ", " $brand ")) {
            if (str_starts_with($model, 'podium dirt series ')) {
                $aliases[] = substr($model, 7);
            }
            foreach (explode(' ', $model) as $word) {
                if (! preg_match('/^[a-z]{5,}$/', $word)) {
                    continue;
                }
                foreach (explode(' ', $text) as $typed) {
                    if ($typed !== $word && self::typo($word, $typed)) {
                        $aliases[] = str_replace($word, $typed, $model);
                    }
                }
            }
        }
        foreach ($aliases as $alias) {
            if (! str_contains(" $text ", " $alias ")) {
                continue;
            }
            $rest = preg_replace('/\b'.preg_quote($alias, '/').'\b/', ' ', $text, 1);
            $rest = preg_replace('/\b'.preg_quote($brand, '/').'\b/', ' ', $rest);
            $rest = trim(preg_replace('/\s+/', ' ', $rest));
            // Không suy ra từ một phần tên, ghép hai xe hoặc bỏ qua mã khác.
            $rest = preg_replace('/\bkhong phai (?:ban )?advanced\b/', '', $rest);
            if (preg_match('/\b(?:advanced|pro|plus|gen|disc|mips|kom|slr|sl|comp|giant|trek|specialized|cannondale|lezyne|giro|camelbak|sku|[a-z]+\d+[a-z]*)\b/', $rest)) {
                return null;
            }

            return $rest;
        }

        return null;
    }

    private static function typo(string $word, string $typed): bool
    {
        if (strlen($typed) === strlen($word) + 1) {
            return preg_replace('/([a-z])\1/', '$1', $typed, 1) === $word;
        }
        if (strlen($typed) === strlen($word)) {
            for ($i = 1; $i < strlen($word); $i++) {
                $swap = $word;
                [$swap[$i], $swap[$i - 1]] = [$swap[$i - 1], $swap[$i]];
                if ($typed === $swap) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function editionMatches(string &$text, array $edition): bool
    {
        preg_match_all('/\b(?:19|20)\d{2}\b/', $text, $years);
        foreach ($years[0] as $year) {
            if ((int) $year !== ($edition['nam_mau'] ?? null)) {
                return false;
            }
        }
        // Xóa cả cụm sau khi đối chiếu năm. Nếu chỉ xóa số, “bản 2019 có”
        // trở thành “ban co” và dễ bị nhận nhầm là mã thị trường hoặc bảng cỡ.
        $text = preg_replace('/\b(?:(?:phien ban|ban|doi|nam) )?(?:19|20)\d{2}\b/', ' ', $text);
        $text = str_replace('o ca hai', 'ca hai', $text);
        $markets = implode('|', array_keys(self::MARKETS));
        preg_match_all('/\b(?:thi truong |ban |cau hinh |tai |o )('.$markets.')\b|\b(us|uk|vn|jp|gb|usa|canada|nhat ban|viet nam|hoa ky|my|duc|ba lan)\b/', $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            if (self::MARKETS[$match[2] ?? $match[1]] !== ($edition['thi_truong'] ?? null)) {
                return false;
            }
            $text = str_replace($match[0], ' ', $text);
        }

        // Đã tách năm và thị trường đối chiếu được. Không bỏ qua phiên bản còn lạ.
        $text = preg_replace('/\bban (?:co ban|thuong|phuoc nhun)\b/', ' ', $text);

        return ! preg_match('/\b(?:thi truong|doi nao|nam nao|doi moi|phien ban|ban (?:nhat|thai|han|trung|uc|phap|y|eu|an do)|thai lan|dai loan|chau au|han quoc|trung quoc|singapore|australia|merida|bianchi|scott|canyon|pinarello|asama|trinx)\b/', $text);
    }

    private static function chart(string $query, string $rest, array $source): ?array
    {
        $ranges = $source['sizes'] ?? [];
        $rest = str_replace('ban phuoc nhun', '', $rest);
        if (! $ranges || preg_match('/\b(?:chan trong|inseam|chieu dai|yen|can nang|tai trong|kg|phanh|phuoc|vat lieu|bang gi|lop|banh|tay de|lip)\b/', $rest)) {
            return null;
        }
        $height = null;
        if (RiderSize::mentionsMeasurement($query)) {
            $height = RiderSize::extractHeight($query);
            if ($height === null) {
                return null;
            }
        }
        $rest = preg_replace('/\b(?:[12]m\d{1,2}|\d{2,3}(?: \d)? ?cm|[12] \d{1,2} ?m)\b/', ' ', $rest);
        // M/L đã được chuẩn hóa thành ML. Giữ cả nhãn sau "hoặc", "hay" và dấu phẩy.
        $frames = self::requestedFrames($rest);
        $matching = array_filter($ranges, static fn ($r) => $height === null || ($height >= $r['tu'] && $height <= $r['den']));
        $labels = array_map(self::normalize(...), array_column($matching, 'khung'));
        if (! $labels || array_diff($frames, $labels) || preg_match('/\b\d+\b/', $rest)) {
            return null;
        }

        return ['khoang_chieu_cao'];
    }

    public static function requestedFrames(string &$rest): array
    {
        $frames = [];
        $rest = preg_replace_callback('/\b(?:(?:size|co|khung|va|hoac|hay) (\d{2})|([2-9]xl|x{0,4}[sl]|ml|m))\b/', static function ($match) use (&$frames) {
            $frames[] = $match[1] ?: $match[2];

            return ' ';
        }, $rest);

        return $frames;
    }

    private static function specs(string $rest, array $source): ?array
    {
        // Không có trường cấu trúc cho các thuộc tính này trong kho hiện hành.
        if (preg_match('/\b(?:hanh trinh|tai trong|tai toi da|chieu dai|chieu rong|do day|goc|hinh hoc|thoi gian|thoi luong|gio|bao hanh|toc do toi da|quang duong|mm|kg|watt|gioi han|gia bao nhieu|xuat xu|ma mau|mau sac|duong kinh dia|luong dien|cong suat)\b/', $rest)) {
            return null;
        }
        // Sau khi bỏ dấu, “thẳng” có thể thành “thắng”, “văn” có thể thành “van”.
        $rest = strtr($rest, ['van phong' => 'cong so', 'cong hay thang' => 'kieu gi',
            'banh truoc' => 'phia truoc', 'suon' => 'khung', 'giam chan phia truoc' => 'phuoc truoc',
            'giam chan ca hai dau' => 'giam xoc sau', 'giam chan o ca hai dau' => 'giam xoc sau',
            'banh bao nhieu inch' => 'co banh', 'nhun phia sau' => 'giam xoc sau']);
        if (preg_match('/\b\d+\b/', $rest)) {
            return null;
        }
        $parsed = ProductQuestion::parse($rest, 'san_pham');
        if (! $parsed) {
            return null;
        }
        $meta = $source['metadata'];
        $available = ($meta['tai_lieu']['thong_so_hang'] ?? []) + ($meta['thong_so'] ?? []);
        $keys = [];
        foreach ($parsed->fields as $field => $qualifier) {
            if ($field === 'Tay lái' && ! isset($available[$field]) && preg_match('/\b(?:ghi dong|tay lai)\b/', LocalIndex::normalize($available['Thiết kế'] ?? ''))) {
                $field = 'Thiết kế';
            }
            if ($field === 'Giảm xóc sau' && str_contains(LocalIndex::normalize($available['Thiết kế'] ?? ''), 'duoi cung')) {
                $field = 'Thiết kế';
            }
            if (! isset($available[$field]) || ! str_contains($source['body'], $field.': '.$available[$field].'.')) {
                return null;
            }
            $keys[] = $field;
        }

        if (! $keys && preg_match('/\b(?:bao nhieu|thong so|kich thuoc|chinh xac|ty so|tri so|khoang cach|do cao)\b/', $rest)) {
            return null;
        }

        // Một câu về đặc tính chưa nhận diện không được tự động chuyển thành hỏi mô tả.
        if (! $keys && ! preg_match('/\b(?:gioi thieu|mo ta|nhu cau|muc dich|phu hop|danh cho|dung cho|hop di|co hop|di lam|du lich|duong (?:nhua|soi|dat|truong|mon)|loi mon|duong nao|mat duong|gravel|hybrid|dia hinh|duoi cung|tap|chuyen dai|dap dai|thoai mai|mang theo|bo tui|di pho|chay trail|di trail|soi duong)\b/', $rest)) {
            return null;
        }

        return $keys ?: ['mo_ta'];
    }
}
