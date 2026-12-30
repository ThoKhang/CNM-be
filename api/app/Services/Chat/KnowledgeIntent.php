<?php

namespace App\Services\Chat;

/**
 * Câu hỏi nối tiếp chỉ được chuyển thành mã đã biết. Không ghép lời khách,
 * lịch sử hay câu trả lời cũ vào truy vấn tìm tài liệu.
 */
final class KnowledgeIntent
{
    public const FIELDS = [
        'phanh' => 'phanh', 'phuoc' => 'phuoc', 'lop' => 'lop', 'lip' => 'lip',
        'tay_de' => 'tay de', 'khung' => 'khung', 'banh' => 'co banh',
        'tay_lai' => 'tay lai', 'coc_yen' => 'coc yen', 'khoi_luong' => 'khoi luong',
        'pin' => 'dung luong pin', 'dung_tich' => 'dung tich', 'cong_sac' => 'cong sac',
        'thiet_ke' => 'thiet ke', 'giam_xoc_sau' => 'giam xoc sau', 'kieu_mu' => 'kieu mu',
        'nap_binh' => 'nap binh', 'kich_thuoc_binh' => 'kich thuoc binh', 'he_chinh' => 'he chinh',
        'ket_cau' => 'ket cau', 'do_sang' => 'do sang toi da', 'khang_nuoc' => 'khang nuoc',
        'dong_ho' => 'dong ho', 'dau_bom' => 'dau bom', 'ap_suat' => 'ap suat toi da',
        'loai_bom' => 'loai bom', 'tuong_thich' => 'tuong thich',
    ];

    private const ALIASES = [
        'thang' => 'phanh', 'phuoc truoc' => 'phuoc', 'giam xoc truoc' => 'phuoc',
        'vo xe' => 'lop', 'lop xe' => 'lop', 'ghi dong' => 'tay lai', 'banh xe' => 'co banh',
        'kich thuoc banh' => 'co banh', 'trong luong' => 'khoi luong', 'chat lieu khung' => 'khung',
        'vat lieu khung' => 'khung', 'khung xe' => 'khung', 'phuoc sau' => 'giam xoc sau',
        'pin' => 'dung luong pin', 'chong nuoc' => 'khang nuoc', 'do sang' => 'do sang toi da',
        'tay bam de' => 'tay de', 'tay so' => 'tay de', 'banh' => 'co banh',
    ];

    /** Tối đa ba đặc tính trong một lượt, không chấp nhận trường thừa hoặc lặp. */
    public static function fields(string $intent): array
    {
        $keys = explode('+', $intent);
        if (count($keys) > 3 || count(array_unique($keys)) !== count($keys) || array_diff($keys, array_keys(self::FIELDS))) {
            return [];
        }

        return array_map(fn ($key) => self::FIELDS[$key], $keys);
    }

    public static function purpose(string $intent): ?string
    {
        if (str_starts_with($intent, 'di:')) {
            $purpose = substr($intent, 3);

            return isset(ShoppingNeeds::PURPOSES[$purpose]) ? $purpose : null;
        }

        return null;
    }

    public static function valid(mixed $intent): bool
    {
        return is_string($intent) && strlen($intent) <= 64
            && (in_array($intent, ['mo_ta', 'nhu_cau'], true) || self::purpose($intent) !== null || self::fields($intent) !== []);
    }

    public static function asksAboutCategory(string $text): bool
    {
        return (bool) preg_match('~^(?:(?:cho (?:toi|minh) |toi muon |minh muon )?(?:tim hieu|tu van|gioi thieu|noi ro|giai thich)(?: them| ky hon)?(?: ve)? dong(?: xe)? (?:nay|ay)|dong(?: xe)? (?:nay|ay) (?:phu hop voi ai|hop voi ai|danh cho ai|phu hop (?:voi )?(?:dia hinh|duong|nhu cau) nao|di duong nao|dung de lam gi|thi sao))$~D', trim($text, ' .!?'));
    }

    public static function parse(string $text, bool $implicit = false): ?string
    {
        $shortQuestion = str_starts_with($text, 'con ') || str_ends_with($text, '?');
        $text = trim($text, ' ,.!?');
        $text = preg_replace('/^(?:(?:the |vay )?con |cho (?:minh|toi) (?:hoi|biet|xem) |the |vay )/', '', $text);
        $text = trim(preg_replace('/\b(?:cua|tren)$/', '', $text));
        if (preg_match('/^(?:tu van them(?: ve)?|(?:gioi thieu|mo ta|noi ro)(?: them| ky hon)?(?: ve)?|(?:phu hop|hop|danh|dung) (?:voi |cho |de )?(?:ai|nhu cau nao|muc dich gi|di dau|duong nao)|di duong nao thi hop)$/D', $text)) {
            return 'mo_ta';
        }
        if (preg_match('/^(?:tai sao |vi sao )?(?:co )?(?:phu hop|hop)(?: voi)? (?:(?:nhu cau|muc dich)(?: cua)? )?(?:toi|minh)(?: khong| ko| k)?$/D', $text)) {
            return 'nhu_cau';
        }
        // Hỏi về một mục đích cụ thể không sửa bộ lọc mua cho lượt sau.
        if (! $implicit && preg_match('/^(?:co )?(?:phu hop|hop|dung)(?: voi| de| cho)? (.+?)(?: khong| ko| k)?$/D', $text, $use)) {
            foreach (ShoppingNeeds::PURPOSES as $key => $pattern) {
                if (preg_match('~^(?:di |dap )?(?:'.$pattern.')$~D', $use[1])) {
                    return 'di:'.$key;
                }
            }
        }
        if (preg_match('/^(?:(?:toi|minh) (?:nen )?)?(?:chon (?:co|size|khung|co khung) nao|(?:nen )?chon size gi|(?:size|co khung) nao (?:vua|phu hop)(?: voi)? (?:toi|minh)|(?:co )?vua voi chieu cao cua (?:toi|minh) khong)$/D', $text)) {
            return 'vua';
        }
        // Một câu lọc như "khung M", “màu đỏ” hoặc “phanh” không tự chọn xe.
        if ($implicit && ! $shortQuestion && ! preg_match('/\b(?:gi|nao|sao|bao nhieu|va)\b/', $text)) {
            return null;
        }
        $text = preg_replace('/^(?:ca |so sanh |thong so |cho biet |xem )?(?:co |(?:su )?dung (?!tich|luong)|trang bi )?/', '', $text);
        $text = preg_replace('/ (?:thi sao|nhu the nao|the nao|ra sao|(?:la |la loai |loai |bang |lam bang |dung loai |dung )?(?:gi|nao)|bao nhieu)(?: vay| nhe)?$/', '', $text);
        $text = trim(preg_replace('/ (?:cua|tren)$/', '', $text));
        $parts = preg_split('/\s*(?:,|\bva\b|\bvoi\b)\s*/', $text);
        $keys = [];
        foreach ($parts as $part) {
            $key = array_search(self::ALIASES[$part] ?? $part, self::FIELDS, true);
            if ($key === false || in_array($key, $keys, true)) {
                return null;
            }
            $keys[] = $key;
        }

        return count($keys) <= 3 ? implode('+', $keys) : null;
    }
}
