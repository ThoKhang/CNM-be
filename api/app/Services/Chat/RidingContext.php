<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Tín hiệu để hỏi tiếp. Không lưu địa chỉ, nghề nghiệp hay toàn văn vào bộ lọc. */
final class RidingContext
{
    public const CUES = [
        'tiet_kiem' => '(?:kinh te|tai chinh|ngan sach|hau bao|chi phi)(?: hoi| kha| rat| con)? (?:han che|eo hep|it|khong nhieu)|(?:it|khong nhieu) tien|(?:muon|can|uu tien) tiet kiem|gia sinh vien|vua tui tien',
        'moi_tap' => '(?:moi bat dau|moi tap|moi hoc|moi lam quen voi) (?:di )?(?:dap xe|xe dap|dap)|nguoi moi(?: choi| tap| bat dau)?|chua (?:tung dap xe|co kinh nghiem dap xe)',
        'mang_xe' => 'xe (?:dap )?(?:that |cang )?nhe|xe (?:dap )?khong qua nang|(?:be|vac|mang|khieng|xach) (?:xe )?(?:len|xuong) (?:cau thang|tang|lau)|(?:de|phai|hay|thuong) (?:mang|be|vac|xach|khieng) xe|uu tien (?:trong luong|khoi luong) (?:nhe|thap)',
        'doc' => '(?:nhieu|leo|len|xuong|qua|co|duong) doc|doc (?:cao|dung|dai)|doi doc',
        'bang' => 'duong (?:bang(?: phang)?|phang)|bang phang|it doc|khong (?:co )?doc',
        'nhua' => 'duong nhua|mat (?:duong )?nhua|duong be tong',
        'go_ghe' => 'duong (?:xau|dat|soi da|go ghe|gap ghenh)|nhieu o ga|go ghe',
    ];

    private const KM = '~(?<![\w.,+\-])(\d{1,3}(?:[.,]\d{1,2})?)\s*km\b(?:\s*/\s*(?:ngay|luot|chieu))?(?!\s*/)~';

    private const REMOVE = '~\b(?:bo|xoa|quen) (?:quang duong|khoang cach|mat duong|dia the|yeu cau xe nhe|uu tien tiet kiem|dieu kien di xe)\b~';

    public static function mentions(string $text): bool
    {
        return (bool) preg_match(self::REMOVE, $text) || (bool) preg_match('/\d\s*(?:km|kg)\b/', $text)
            || (bool) preg_match('~\b(?:'.implode('|', self::CUES).')\b~', $text);
    }

    public static function extract(string &$text, array &$previous, array &$filters): bool
    {
        // Số cân của người đi xe không phải tiêu chí cân nặng của xe.
        if (preg_match('~\b(?:xe (?:dap )?(?:nang |nhe )?|(?:khoi luong|trong luong|tai trong)(?: xe)? |duoi |tren |hon |toi da |toi thieu |khong qua )\d+(?:[.,]\d+)?\s*kg\b~', $text)) {
            throw new InvalidArgumentException('Mình chưa có khối lượng và tải trọng đã xác minh cho từng xe. Bạn muốn tiếp tục lọc theo mục đích và giá trước không?');
        }
        if (preg_match('~\d\s*km\s*(?:/\s*(?:h|gio)|moi gio|gio)\b~', $text)) {
            throw new InvalidArgumentException('Mình chưa thể lọc theo tốc độ. Bạn cho biết quãng đường thường đi bằng km nhé.');
        }
        $old = $previous['boi_canh_di_xe'] ?? [];
        $text = preg_replace_callback(self::REMOVE, static function ($match) use (&$old, &$previous) {
            $remove = match (true) {
                str_ends_with($match[0], 'mat duong') => ['nhua', 'go_ghe'],
                str_ends_with($match[0], 'dia the') => ['doc', 'bang'],
                str_ends_with($match[0], 'xe nhe') => ['mang_xe'],
                str_ends_with($match[0], 'tiet kiem') => ['tiet_kiem'],
                str_ends_with($match[0], 'dieu kien di xe') => array_keys(self::CUES),
                default => [],
            };
            $old = array_values(array_diff($old, $remove));
            if (! $remove || str_ends_with($match[0], 'dieu kien di xe')) {
                unset($previous['quang_duong_km']);
            }

            return ' ';
        }, $text, -1, $removed);
        if ($removed) {
            unset($previous['boi_canh_di_xe']);
            if ($old) {
                $previous['boi_canh_di_xe'] = $old;
            }
        }

        if (preg_match('/\d\s*km\b/', $text)) {
            if (preg_match_all(self::KM, $text, $distances) !== 1
                || preg_match('~\d\s*(?:-|–|den|toi|hoac|hay)\s*\d+\s*km\b~u', $text)) {
                throw new InvalidArgumentException('Bạn thường đạp khoảng bao nhiêu km? Cho mình một con số đại diện nhé.');
            }
            $km = (float) str_replace(',', '.', $distances[1][0]);
            if ($km <= 0) {
                throw new InvalidArgumentException('Bạn ghi lại quãng đường thường đi giúp mình nhé.');
            }
            $filters['quang_duong_km'] = floor($km) === $km ? (int) $km : $km;
            $text = preg_replace('~\b(?:khoang|tam) (?=\d+(?:[.,]\d+)?\s*km\b)~', '', $text);
            $text = preg_replace(self::KM, ' ', $text);
        }

        $text = preg_replace('/\bkhong (?:co )?doc\b/', 'bang phang', $text);
        $added = [];
        // "Bế xe" không phải màu be. Tách cụm trước khi đọc màu và ngân sách.
        foreach (self::CUES as $key => $pattern) {
            if (preg_match('~\b(?:khong|dung nen|tranh)(?: thich| muon| can| phai| hay| thuong)? (?:'.$pattern.')\b~', $text)) {
                throw new InvalidArgumentException('Bạn cho mình biết đặc điểm đường đi hoặc tiêu chí muốn giữ nhé.');
            }
            $text = preg_replace('~\b(?:'.$pattern.')\b~', ' ', $text, -1, $count);
            if ($count) {
                $added[] = $key;
            }
        }
        if ($added) {
            foreach ([['doc', 'bang'], ['nhua', 'go_ghe']] as $pair) {
                if (array_intersect($added, $pair)) {
                    $old = array_diff($old, $pair);
                }
            }
            $filters['boi_canh_di_xe'] = array_values(array_unique([...$old, ...$added]));
        }
        $text = trim(preg_replace('/\s+/', ' ', $text));

        return $removed > 0;
    }

    public static function economical(array $filters): bool
    {
        return isset($filters['gia_re_nhat']) || (! isset($filters['gia_mong_muon'])
            && in_array('tiet_kiem', $filters['boi_canh_di_xe'] ?? [], true));
    }
}
