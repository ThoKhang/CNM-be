<?php

namespace App\Services\Chat;

use App\Services\Rag\RiderSize;
use InvalidArgumentException;

/** Chuẩn hóa có giới hạn. Không đoán lại tên hãng, tên xe, SKU hay con số bị gõ sai. */
final class ShoppingLanguage
{
    private const DIGITS = ['khong' => 0, 'mot' => 1, 'hai' => 2, 'ba' => 3, 'bon' => 4,
        'tu' => 4, 'nam' => 5, 'lam' => 5, 'sau' => 6, 'bay' => 7, 'tam' => 8, 'chin' => 9];

    private const NEW_RIDER = '(?:cho|tang) (?:em trai|em gai|anh trai|chi gai|bo(?! loc)|me|ba|vo|chong|ban (?:minh|toi|gai|trai)|con(?! (?:nay|ay|thu|so|dau|cuoi))|be)|nguoi khac|tre em|(?:doi|thay|chuyen sang) nguoi (?:di(?: xe)?|lai|dung xe|dap)|(?:gio|bay gio|lan nay|chuyen sang|quay lai) (?:(?:toi|minh) )?(?:tim |mua )?(?:xe )?cho (?:toi|minh)(?! (?:xem|hoi|biet))';

    private const PHRASES = [
        '~\b(?:di hoc hang ngay|toi truong|di den truong|di hoc o truong)\b~' => 'di hoc',
        '~\b(?:di van phong|di lam hang ngay|di den cong ty|di toi cong ty)\b~' => 'di lam',
        '~\b(?:tap the thao|tap the duc|ren luyen suc khoe)\b~' => 'the thao',
        '~\b(?:di phuot|dap phuot|di du lich|di duong dai|di xa|dap duong dai|di tour)\b~' => 'di tour',
        '~\b(?:xe dap dia hinh|xe dia hinh|mtb bike)\b~' => 'dia hinh',
        '~\b(?:xe dap duong truong|xe dap dua|xe dua duong truong|roadbike)\b~' => 'duong truong',
        '~\b(?:xe dap thanh pho|xe thanh pho|citybike|xe dap duong pho|di trong pho)\b~' => 'do thi',
        '~\bkinh phi\b~' => 'ngan sach',
        '~\b(?:neu duoc thi|neu co thi)\b~' => 'uu tien',
        '~\b(?:xanh duongg|xanh bien|xanh nuoc bien)\b~' => 'xanh duong',
        '~\b(?:xanh la cay|xanh laa)\b~' => 'xanh la',
        '~\b(?:denn|dden)\b~' => 'black',
        '~\b(?:sizee|szie|sz)\b~' => 'size',
        '~\b(?:duoi muc|thap hon|it hon|re hon)(?= \d)~' => 'duoi',
        '~\b(?:khong vuot qua|khong vuot|cao nhat|nhieu nhat|toi da la|khong qua muc)\b~' => 'toi da',
        '~\b(?:it nhat|toi thieu la)\b~' => 'toi thieu',
        '~\b(?:cho (?:minh|toi) hoi|giup (?:minh|toi)|giup voi)\b~' => ' ',
    ];

    public static function reset(string $text): bool
    {
        return self::differentRider($text) || self::restart($text) !== $text;
    }

    /** Không suy ra đổi người từ một câu liên hệ như “gửi email cho người khác”. */
    public static function explicitReset(string $text): bool
    {
        return self::restart($text) !== $text
            || (bool) preg_match('~^(?:(?:toi|minh|em|hay|gio|bay gio|muon|can|mua|tim|xe|xe dap) )*(?:'.self::NEW_RIDER.')\b~', $text);
    }

    public static function restart(string $text): string
    {
        // "Xóa bộ lọc màu" chỉ thay đổi màu, không xóa cả hồ sơ.
        return trim(preg_replace('~\b(?:(?:lam lai |tim lai |bat dau lai )?tu dau|bat dau lai|reset(?: bo loc| ngu canh)?|(?:bat dau )?(?:cuoc tu van|nhu cau) moi|(?:xoa|quen) (?:het|tat ca)(?: bo loc| nhu cau| ngu canh)?|(?:xoa|quen) (?:nhu cau|ngu canh|bo nho)|(?:xoa|bo) bo loc(?! (?:mau|gia|ngan sach|hang|khung|chieu cao|banh|size|chat lieu|3d|muc dich|kieu dang|phong cach|thuong hieu)\b))\b~', ' ', $text));
    }

    public static function negatedChange(string $text): bool
    {
        $text = self::currentRider($text);

        return (bool) preg_match('~\b(?:dung|khong|ko|k|chua)(?: muon| can| phai)? (?:xoa|bo (?:bo loc|mau|gia|ngan sach|chieu cao|kieu dang|phong cach|dieu kien di xe|mat duong|quang duong|dia the|uu tien tiet kiem|yeu cau xe nhe)|quen|bat dau lai|lam lai|reset|doi (?:nguoi|model|xe|sang)|chuyen sang|quay lai|tro lai|(?:mua |tim )?(?:xe )?(?:cho|tang) )~', $text);
    }

    private static function currentRider(string $text): string
    {
        // “Không mua cho em trai nữa, giờ mua cho tôi” chỉ dùng vế xác nhận.
        if (preg_match('~^(?:(?:toi|minh) )?khong (?:mua |tim )?(?:xe )?(?:'.self::NEW_RIDER.') nua[,.;]? (.+)$~', $text, $next)
            && self::differentRider($next[1])) {
            return $next[1];
        }

        return $text;
    }

    public static function asksAboutStyle(string $text): bool
    {
        return ShoppingClauses::sporty($text)
            || (bool) preg_match('~\b(?:xe (?:dap )?(?:trong |nhin |that )?(?:dep|bat mat|ca tinh|thoi trang)|kieu dang|ngoai hinh|phong cach)\b~', $text);
    }

    /** Những lượt chỉ bổ sung tiêu chí mua đi vào SQL, kể cả khi bật hỏi kiến thức công khai. */
    public static function isRefinement(string $input): bool
    {
        $text = VietnameseInput::fold($input);
        if (self::reset($text) || PriceReference::positionOnly($text) || self::asksAboutStyle($text)
            || preg_match('~\b(?:mua|tim|kiem|can) (?:mot |1 )?(?:chiec |con )?xe\b~', $text)
            || (RidingContext::mentions($text) && ! preg_match('/\b(?:huong dan|la gi|vi sao|cach chon|bao duong)\b/', $text))
            || preg_match('~\b(?:ngan sach|muon mua|tim xe|kiem xe|(?:duoi|tren|toi da|toi thieu) (?=\d))\b|\d\s*(?:tr\d{1,3}|trieu|tr|cu|k|nghin|ngan|dong|chai)\b~', $text)
            || preg_match('~\b(?:(?:bo|xoa|quen) (?:bo loc |loc |gioi han )?(?:mau|hang|khung|chieu cao|banh|size|chat lieu|3d|muc dich|kieu dang|phong cach|thuong hieu)|uu tien|loai tru|(?<!giai )(?<!chu )thich(?! hop\b)|ghet|khong (?:lay|thich|muon|chon)|doi sang|doi thanh|mau nao cung duoc|mau khac|re nhat)\b~', $text)) {
            return true;
        }
        // “Tôi cao 1m75, tôi nên đi xe nào?” vẫn phải giữ bộ lọc dù khách bật tra cứu.
        if (RiderSize::mentionsMeasurement($text) && preg_match('~\b(?:nen )?(?:di|mua|chon) (?:xe|model)(?: dap)? nao\b~', $text)) {
            return true;
        }
        // Giữ đường hỏi bảng cỡ theo tên xe, kiến thức và cách chọn xe.
        if (preg_match('~\b(?:chon (?:xe|khung|co|size)|co nao|khung nao|size nao|bang co|nen|huong dan|la gi|vi sao|nhu the nao|khac nhau|bao duong|chinh sach)\b~', $text)) {
            return false;
        }

        return RiderSize::mentionsMeasurement($text)
            || (bool) preg_match('/^(?:(?:toi|minh|em) )?(?:cao )?(?:mot |1 )?met\b/', $text)
            || (bool) preg_match('~\b(?:cao \d{3}|'.implode('|', ShoppingNeeds::PURPOSES).'|di duong dai|mau (?:black|red|trang|xanh|den|xam|do)|co 3d)\b~', $text)
            || (bool) preg_match('~^(?:(?:con|chi|lay|chon|them|muon|toi|minh|xe|hang|khung|size|mau|banh) )*(?:'.implode('|', array_keys(ShoppingPreferences::COLORS + ShoppingPreferences::MATERIALS)).'|xxs|xs|s|ml|m|l|xl|xxl|26|27[.,]5|29|700c|mtb|road|gravel|do thi|dia hinh|duong truong)(?: nhe| thi sao)?[.?!]*$~', $text);
    }

    public static function differentRider(string $text): bool
    {
        return (bool) preg_match('~\b(?:'.self::NEW_RIDER.')\b~', $text);
    }

    public static function normalize(string $text): string
    {
        $text = self::currentRider($text);
        // Không sửa từ nằm trong mã có gạch nối. Giữ k của 500k và ký hiệu cỡ.
        $text = preg_replace(array_keys(self::PHRASES), array_values(self::PHRASES), $text);
        $text = preg_replace('/\bxe (?:dap )?khong qua nang\b/', 'xe nhe', $text);
        $text = preg_replace('/\b(?:khong|ko) (?:vuot qua|qua|hon) (?:muc |gia )?/', 'toi da ', $text);
        $text = preg_replace('/\b(?:cao khoang|chieu cao la|cao tam|cao co|cao la) (?=\d)/', 'cao ', $text);
        $text = preg_replace('/\b(?:toi da|khoang|tam|duoi|tren|co|gia|ngan sach)\s+\K(\d{1,3})\s*chai\b(?! nuoc)/', '$1 trieu', $text);
        $text = preg_replace('/\b(?:khong|ko) (?:can|muon) (?:gioi han|loc) gia\b/', 'bo gia', $text);
        $text = preg_replace('/\b(?:xoa|bo) bo loc /', 'bo ', $text);
        $text = preg_replace('/\b(?:quen|khong can nho) (?=chieu cao|mau|ngan sach|gia|muc dich|thuong hieu)/', 'bo ', $text);
        $text = RiderSize::spokenHeight($text);
        $text = self::spokenBudget($text);
        $text = preg_replace('/\bcao\s+([12]\d{2})'.VietnameseInput::IMPLICIT_HEIGHT_END.'/u', 'cao $1 cm', $text);
        if (preg_match('/\b(?:khong (?:phai )?(?:cao|chieu cao|ngan sach)\b|khong phai (?:la )?(?=\d))/', $text)) {
            throw new InvalidArgumentException('Bạn ghi lại chiều cao hoặc tổng ngân sách mới, kèm đơn vị nhé.');
        }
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
}
