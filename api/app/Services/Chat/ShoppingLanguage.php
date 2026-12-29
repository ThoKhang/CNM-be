<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Chuẩn hóa có giới hạn. Không đoán lại tên hãng, tên xe, SKU hay con số bị gõ sai. */
final class ShoppingLanguage
{
    private const DIGITS = ['khong' => 0, 'mot' => 1, 'hai' => 2, 'ba' => 3, 'bon' => 4,
        'tu' => 4, 'nam' => 5, 'lam' => 5, 'sau' => 6, 'bay' => 7, 'tam' => 8, 'chin' => 9];

    private const NEW_RIDER = '(?:cho|tang) (?:em trai|em gai|anh trai|chi gai|bo(?! loc)|me|ba|vo|chong|ban (?:minh|toi)|con|be|nguoi khac)|nguoi khac|tre em';

    private const PHRASES = [
        '~(?<![\w-])(?:ko|kh|khongg|khum|k)(?= (?:thich|muon|lay|chon|can|qua|vuot|phai|dung|di|mua|xe|mau|tren|duoi)\b)~' => 'khong',
        '~\b(?:di (?:hok|hocj|hc|hocc)|di hoc hang ngay|toi truong|di den truong|di hoc o truong)\b~' => 'di hoc',
        '~\b(?:di (?:laam|lamf|lamm)|di van phong|di lam hang ngay|di den cong ty|di toi cong ty)\b~' => 'di lam',
        '~\b(?:tap the thao|tap the duc|ren luyen suc khoe)\b~' => 'the thao',
        '~\b(?:di phuot|di phuott|dap phuot|di du lich|di duong dai|di xa|dap duong dai|di tour)\b~' => 'di tour',
        '~\b(?:xe dap dia hinh|xe dia hinh|dia hinhh|dia hin|mtb bike)\b~' => 'dia hinh',
        '~\b(?:xe dap duong truong|xe dap dua|xe dua duong truong|roadbike)\b~' => 'duong truong',
        '~\b(?:xe dap thanh pho|xe thanh pho|citybike|xe dap duong pho|di trong pho)\b~' => 'do thi',
        '~\b(?:ngan sachh|kinh phi)\b~' => 'ngan sach',
        '~\b(?:uu tieng|neu duoc thi|neu co thi)\b~' => 'uu tien',
        '~\b(?:xanh duongg|xanh bien|xanh nuoc bien)\b~' => 'xanh duong',
        '~\b(?:xanh la cay|xanh laa)\b~' => 'xanh la',
        '~\b(?:denn|dden)\b~' => 'black',
        '~\b(?:sizee|szie|sz)\b~' => 'size',
        '~\b(?:duoii|duoi muc|thap hon|it hon|re hon)(?= \d)~' => 'duoi',
        '~\b(?:khong vuot qua|khong vuot|cao nhat|nhieu nhat|toi da la|khong qua muc)\b~' => 'toi da',
        '~\b(?:it nhat|toi thieu la)\b~' => 'toi thieu',
        '~(?<=\d)\s*(?:trieu+u|trie[u]?j|trieu dong|tr dong|trd|trieu vnd)\b~' => ' trieu',
        '~\b(?:cho (?:minh|toi) hoi|giup (?:minh|toi)|giup voi)\b~' => ' ',
    ];

    public static function reset(string $text): bool
    {
        return (bool) preg_match('~\b(?:tu dau|bat dau lai|xoa bo loc|'.self::NEW_RIDER.')\b~', $text);
    }

    public static function differentRider(string $text): bool
    {
        return (bool) preg_match('~\b(?:'.self::NEW_RIDER.')\b~', $text);
    }

    public static function normalize(string $text): string
    {
        // Không sửa từ nằm trong mã có gạch nối. Giữ k của 500k và ký hiệu cỡ.
        $text = preg_replace(array_keys(self::PHRASES), array_values(self::PHRASES), $text);
        $text = preg_replace('/\b(?:khong|ko) (?:vuot qua|qua|hon) (?:muc |gia )?/', 'toi da ', $text);
        $text = preg_replace('/\b(?:cao khoang|chieu cao la|cao tam|cao co|cao la) (?=\d)/', 'cao ', $text);
        $text = preg_replace('/\b(?:toi da|khoang|tam|duoi|tren|co|gia|ngan sach)\s+\K(\d{1,3})\s*chai\b(?! nuoc)/', '$1 trieu', $text);
        $text = preg_replace('/\b(?:khong|ko) (?:can|muon) (?:gioi han|loc) gia\b/', 'bo gia', $text);
        $text = self::spokenHeight($text);
        $text = self::spokenBudget($text);
        $text = preg_replace('/\bcao\s+([12]\d{2})(?![.,]\d|\s*(?:tr|cu|nghin|ngan|k|vnd|dong|d\b|₫|cm|m))\b/u', 'cao $1 cm', $text);
        if (self::differentRider($text)
            && preg_match('~(?:\d\s*(?:cm|m\b|m\d).*\b(?:'.self::NEW_RIDER.')\b|(?:^|[,.] |nhung |con )(?:toi|minh) cao\b)~', $text)) {
            throw new InvalidArgumentException('Bạn ghi riêng chiều cao của người sẽ đi xe giúp mình nhé.');
        }
        if (preg_match('/\b(?:khong (?:di|dung de|chay|phai xe|can xe|co 3d|dien)|khong (?:thich|muon|lay) (?:di|xe (?:mtb|road|gravel|dia hinh))|tre nho)\b/', $text)) {
            throw new InvalidArgumentException('Bạn muốn dùng xe vào mục đích nào? Mình cần biết tiêu chí muốn giữ.');
        }
        $text = preg_replace('/\b(lamp|den) xe (truoc|sau)\b/', '$1 $2', $text);
        $text = preg_replace('/\b(uu tien|thich|ghet|khong muon|khong lay) xe (mau|khung|chat lieu)\b/', '$1 $2', $text);
        $text = preg_replace('/\bxe (hang|thuong hieu) /', '$1 ', $text);
        if (preg_match('/\b(?:re hon|thap hon|duoi) \d[0-9.,]*\s*(?:trieu|tr|cu|k|nghin|dong)\s+(?:so voi|so voi gia|voi|so gia)\b/', $text)) {
            throw new InvalidArgumentException('Bạn cho mình giá tối đa muốn chi thay vì mức chênh lệch nhé.');
        }

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /** Chỉ chuyển số đọc thành chữ số ngay trước đơn vị tiền hoặc hai đầu khoảng dùng chung đơn vị. */
    private static function spokenBudget(string $text): string
    {
        $digits = 'mot|hai|ba|bon|nam|sau|bay|tam|chin';
        $ones = $digits.'|lam|tu';
        $amount = '(?:(?:'.$digits.') tram(?: (?:le |linh )?)?)?(?:(?:(?:'.$digits.') )?muoi(?: (?:'.$ones.'))?|(?:'.$digits.'))|(?:'.$digits.') tram';
        $unit = '(?:trieu|cu|nghin|ngan(?! sach))';
        $pattern = '~\b(?:'.$amount.')(?= (?:'.$unit.'\b|(?:den|toi) (?:'.$amount.') '.$unit.'\b))~';

        return preg_replace_callback($pattern, static function ($m) {
            $number = $digit = 0;
            foreach (explode(' ', $m[0]) as $word) {
                if ($word === 'tram' || $word === 'muoi') {
                    $number += max(1, $digit) * ($word === 'tram' ? 100 : 10);
                    $digit = 0;
                } else {
                    $digit = self::DIGITS[$word] ?? 0;
                }
            }

            return (string) ($number + $digit);
        }, $text);
    }

    private static function spokenHeight(string $text): string
    {
        $digit = 'khong|mot|hai|ba|bon|tu|nam|lam|sau|bay|tam|chin';
        $pattern = '~\b(?:(?:mot|1)\s*)?met\s+('.$digit.')(?:\s+muoi)?(?:\s+('.$digit.'))?\b~';
        $text = preg_replace_callback($pattern, static function ($parts) {
            $tens = self::DIGITS[$parts[1]];
            if ($tens < 2 || in_array($parts[1], ['lam', 'tu'], true)) {
                throw new InvalidArgumentException('Bạn ghi chiều cao theo cm, ví dụ 165 cm nhé.');
            }
            $cm = 100 + 10 * $tens + (isset($parts[2]) ? self::DIGITS[$parts[2]] : 0);

            return "$cm cm";
        }, $text);

        return preg_replace('/(?<![\w.,])(?:(?:mot|1)\s*)?met\s*(\d{1,2})\b/', '1m$1', $text);
    }
}
