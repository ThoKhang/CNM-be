<?php

namespace App\Services\Chat;

use App\Services\Rag\RiderSize;
use InvalidArgumentException;

/** Vị trí tính từ 1. "cuoi" và "dang_xem" chỉ được giải sau khi kiểm tra phiên. */
final readonly class ProductReference
{
    private const ITEM = '(?:chiec|xe|model|mau xe|mau(?= (?:thu|so|nay|ay|kia|dau|cuoi|[1-3])\b)|san pham|phu kien|con|cai)(?: xe)?(?: dap)?';

    // Các từ "từ", "năm", "sau" chỉ là số khi có "thứ" hoặc "số" đứng trước.
    private const REFERENCE = '~\b(?:(?|(?:'.self::ITEM.' )?(?:thu|so) (nhat|mot|hai|ba|bon|tu|nam|sau|bay|tam|chin|muoi|cuoi(?: cung)?|\d+)'
        .'|'.self::ITEM.' (dau(?: tien)?|nhat|mot|hai|ba|cuoi(?: cung)?|\d+))'
        .'(?![.,]\d|\s*(?:trieu|tr|cu|k|nghin|dong|vnd|cm|inch|banh|toc do|tang|cho)\b)'
        .'|'.self::ITEM.' (?:nay|ay|do(?! thi\b)|kia|vua roi|vua chon|dang xem)|no)\b~';

    // Chỉ giữ mã ý định trong lúc chờ người dùng chọn xe.
    public const SPECS = KnowledgeIntent::FIELDS;

    private function __construct(public array $positions, public string $intent, public ?float $height = null) {}

    // Câu rút gọn phải có ý hỏi rõ. "Màu đen" hay "dưới 10 triệu" vẫn là sửa bộ lọc.
    private const IMPLICIT = '~^(?:con )?(?:gia(?: ban)? bao nhieu(?: tien)?|bao nhieu tien|con hang khong|het hang chua|co 3d khong|(?:co |con )?(?:nhung )?mau (?:gi|nao)|(?:(?:su )?dung )?(?:phanh|phuoc|lop|tay de|khung) (?:gi|loai gi|thi sao)|co vua voi chieu cao cua (?:toi|minh) khong)[.?!]*$~D';

    public static function mentions(string $input): bool
    {
        $text = CatalogVocabulary::fold($input);

        return preg_match(self::REFERENCE, $text) || preg_match(self::IMPLICIT, $text)
            || KnowledgeIntent::parse($text, implicit: true) !== null;
    }

    public static function canWait(string $intent): bool
    {
        if (preg_match('~^bien_the:(XXS|XS|S|M/L|M|L|XL|XXL|[3-7]\d):(.*)$~D', $intent, $matches)) {
            return $matches[2] === '' || in_array($matches[2], ShoppingPreferences::COLORS, true);
        }

        return KnowledgeIntent::valid($intent) || in_array($intent, ['gia', 'ton', 'mau', 'co_3d', 'co_khung', 'vua'], true)
            || (str_starts_with($intent, 'mau:') && in_array(substr($intent, 4), ShoppingPreferences::COLORS, true));
    }

    public static function parse(string $input): ?self
    {
        $text = CatalogVocabulary::fold($input);
        if (preg_match(self::IMPLICIT, $text)) {
            $text = 'no '.preg_replace('/^con (?!(?:hang|mau) )/', '', $text);
        }
        // “Còn đầu bơm” và “còn độ sáng” dễ bị đọc nhầm thành “con đầu” hoặc “con đó”.
        if ($implicit = KnowledgeIntent::parse($text, implicit: true)) {
            return new self(['dang_xem'], $implicit);
        }
        if (! preg_match(self::REFERENCE, $text)) {
            return null;
        }
        // Các thao tác tài khoản, đổi người lái, xóa và đơn hàng vẫn đi qua chốt kiểm tra cũ.
        if (ShoppingLanguage::reset($text)
            || preg_match('~\b(?:otp|mat khau|api key|cccd|sdt|so dien thoai|email|dia chi|tai khoan|don hang|ma don|tra don|huy don|hoan tien|dat don|xd-|nhan vien|prompt|he thong|bo qua)\b|@~', $text)) {
            return null;
        }
        $positions = [];
        $rest = preg_replace_callback(self::REFERENCE, static function ($match) use (&$positions) {
            $positions[] = match ($match[1] ?? null) {
                null => 'dang_xem',
                'dau', 'dau tien', 'nhat', 'mot', '1' => 1,
                'hai', '2' => 2,
                'ba', '3' => 3,
                'cuoi', 'cuoi cung' => 'cuoi',
                default => 0,
            };

            return ' ';
        }, $text);
        if (PriceReference::requested($text) && count($positions) === 1) {
            // Không để chỉ số ngoài danh sách rơi về trường hợp lấy một thẻ duy nhất.
            if ($positions[0] === 0) {
                return new self($positions, 'khong_ro');
            }

            return null;
        }
        $rest = trim(preg_replace('/\s+/', ' ', $rest), ' .,?!');
        if (count($positions) === 1 && preg_match('/\b(?:voi|va|vs) ([1-3])$/D', $rest, $pair)) {
            $positions[] = (int) $pair[1];
            $rest = trim(substr($rest, 0, -strlen($pair[0])));
        }
        if (count($positions) > 2 || str_contains($rest, 'hoac') || preg_match('/\b(?:hay la|nhung(?! mau)|tru|ngoai|khong phai|dung chon)\b/', $rest)) {
            return new self($positions, 'khong_ro');
        }
        if (count($positions) === 2) {
            // “Khung và lốp xe 2 với xe 1” có hai liên từ với vai trò khác nhau.
            $attributes = trim(preg_replace('/\b(?:so sanh|giua)\b/', ' ', $rest));
            $attributes = trim(preg_replace('/^(?:va|voi|vs|so voi) | (?:va|voi|vs|so voi)$/', '', $attributes));
            if (($intent = KnowledgeIntent::parse($attributes)) && KnowledgeIntent::valid($intent)) {
                return new self($positions, $intent);
            }
            $rest = trim(preg_replace('/\b(?:so sanh|so voi|va|voi|vs|giua|khac nhau the nao|chenh nhau bao nhieu)\b|,/', ' ', $rest));
            $rest = preg_replace('/\s+/', ' ', $rest);
            if ($rest === '' || preg_match('/^(?:gia|gia ban|giup (?:toi|minh)|(?:chiec|xe|con) nao re hon)$/D', $rest)) {
                return new self($positions, 'so_sanh');
            }
        } elseif (preg_match('/\bso sanh\b/', $rest)) {
            return new self($positions, 'khong_ro');
        }

        if (count($positions) === 1 && preg_match('/^(?:con|the|vay) /', $text)
            && preg_match('/^(?:(?:con|the|vay) )?thi (?:sao|the nao)$/D', $rest)) {
            return new self($positions, 'tiep_noi');
        }

        $rest = preg_replace('/\b(?:cho (?:toi|minh) (?:hoi|xem|biet)|giup (?:toi|minh)|toi muon xem|toi chon|minh chon|cho xem|nhe|nha|thi sao|vay|the$|a)\b/', ' ', $rest);
        $rest = trim(preg_replace('/\s+/', ' ', $rest), ' .,?!');
        if (in_array($rest, ['', 'chon', 'xem', 'con', 'chi tiet', 'thong tin', 'cho minh xem', 'la xe gi', 'ten gi'], true)) {
            return new self($positions, 'xem');
        }

        if ($knowledge = KnowledgeIntent::parse($rest)) {
            return new self($positions, $knowledge);
        }

        $rest = preg_replace('~\bm\s*/\s*l\b~', 'ml', $rest);
        if (preg_match('~^(?:co |con )?(?:mau ('.implode('|', array_keys(ShoppingPreferences::COLORS)).') (?:va )?)?(?:size|co khung|khung) (xxs|xs|s|ml|m|l|xl|xxl|[3-7]\d)(?: khong| ko| k| con hang khong)?$~D', $rest, $variant)) {
            $size = $variant[2] === 'ml' ? 'M/L' : strtoupper($variant[2]);
            $color = ShoppingPreferences::COLORS[$variant[1]] ?? '';

            return new self($positions, 'bien_the:'.$size.':'.$color);
        }

        try {
            $rest = RiderSize::spokenHeight($rest);
        } catch (InvalidArgumentException) {
            return new self($positions, 'khong_ro');
        }
        if (preg_match('/\bcó\s+khung\s+gì\b/iu', $input) && $rest === 'co khung gi') {
            return new self($positions, 'khung');
        }
        if (RiderSize::mentionsMeasurement($rest) || preg_match('/\b(?:chieu cao|vua|size|co khung(?! (?:bang|lam|chat|vat))|chon khung|cao \d{3})\b/', $rest)) {
            $rest = preg_replace('/\bcao ([12]\d{2})\b(?![.,]\d|\s*cm)/', 'cao $1 cm', $rest);
            $height = RiderSize::mentionsMeasurement($rest) ? RiderSize::extractHeight($rest) : null;
            $words = preg_split('/[\s,]+/', $rest, -1, PREG_SPLIT_NO_EMPTY);
            if (array_diff($words, explode(' ', 'toi minh em nguoi di cao co khung size phu hop vua chieu voi cua khong chon nao duoc nen ko k bao nhieu thi sao gi'))) {
                return new self($positions, 'khong_ro');
            }
            if ($height === null && in_array('cao', $words, true) && ! str_contains($rest, 'chieu cao')) {
                return new self($positions, 'khong_ro');
            }
            $fit = $height !== null || preg_match('/\b(?:chieu cao|vua|phu hop|chon|nen|nao)\b/', $rest);

            return new self($positions, $fit ? 'vua' : 'co_khung', $height);
        }

        return new self($positions, self::intent($rest));
    }

    private static function intent(string $rest): string
    {
        $rest = trim(preg_replace('/\b(?:hien tai|bay gio|hom nay|cua|tren)\b/', ' ', $rest));
        $rest = trim(preg_replace('/\s+/', ' ', $rest));
        if (preg_match('/^(?:con |co )?(?:gia(?: ban)?(?: la)?(?: bao nhieu)?(?: tien)?|bao nhieu(?: tien)?|bao gia|gia sao)$/D', $rest)) {
            return 'gia';
        }
        if (preg_match('/^(?:co |con )?(?:con hang|hang|het hang|ton kho|con ban|co san|con)(?: khong| ko| k| chua)?$/D', $rest)) {
            return 'ton';
        }
        if (preg_match('/^(?:co |xem )?(?:mo hinh )?3d(?: khong| ko| k)?$/D', $rest)) {
            return 'co_3d';
        }
        if (preg_match('/^(?:con |co |con co )?(?:nhung |cac )?(?:mau )?('.implode('|', array_keys(ShoppingPreferences::COLORS)).')(?: khong| ko| k| khong vay| con hang khong)?$/D', $rest, $color)) {
            return 'mau:'.ShoppingPreferences::COLORS[$color[1]];
        }
        if (preg_match('/^(?:co |con |con co )?(?:nhung |cac )?mau(?: sac)?(?: gi| nao| khac| khac khong| nao khac| nao khac khong| gi khong| nao khong)?$/D', $rest)) {
            return 'mau';
        }
        if (preg_match('~^(?:co )?(?:(?:su )?dung )?(?:phanh|thang) (?:dia|dia dau|dia co|vanh|dau|co)(?: khong| ko| k)?$~D', $rest)) {
            return 'phanh';
        }
        $rest = strtr($rest, ['thang' => 'phanh', 'giam xoc truoc' => 'phuoc', 'phuoc truoc' => 'phuoc',
            'ghi dong' => 'tay lai', 'banh xe' => 'co banh', 'trong luong' => 'khoi luong', 'nang bao nhieu' => 'khoi luong',
            'banh bao nhieu inch' => 'co banh', 'vo xe' => 'lop']);
        $field = trim(preg_replace('/\b(?:su dung|dung(?! (?:tich|luong))|loai|gi|nao|nhu the nao|the nao|trang bi|vat lieu|chat lieu|lam bang|bang|lam tu|bao nhieu|la)\b/', ' ', $rest));
        $field = trim(preg_replace('/\s+/', ' ', $field));
        if (str_starts_with($field, 'co ') && $field !== 'co banh') {
            $field = substr($field, 3);
        }

        return array_search($field, self::SPECS, true) ?: 'khong_ro';
    }
}
