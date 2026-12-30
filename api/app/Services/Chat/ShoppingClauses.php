<?php

namespace App\Services\Chat;

use InvalidArgumentException;

/** Tách các vế trong cùng một lượt sau khi đã nhận diện SKU và tên mẫu. */
final class ShoppingClauses
{
    private const STYLE = '(?:(?:kieu dang|phong cach|ngoai hinh|thiet ke|kieu|dang|form|nhin|trong|ve ngoai|gu)(?: xe)?(?: trong| nhin| hoi| that| rat| co ve| kieu| dang| chat)* (?:the thao|sporty)|sporty)';

    public static function sporty(string $text): bool
    {
        return (bool) preg_match('~\b'.self::STYLE.'\b~', $text);
    }

    public static function extract(string &$text, array &$filters): void
    {
        // Số lượng một chiếc không phải một đầu của khoảng ngân sách.
        $text = preg_replace('~(?<![\w.,+-])1 (?:chiec |con |cai )?(?=xe\b|mu bao hiem\b|non bao hiem\b|binh nuoc\b)~', '', $text);
        self::correction($text);
        if (self::sporty($text)) {
            if (preg_match('~\b(?:khong|ghet|tranh|loai tru)(?: thich| muon| lay| can| chon| phai| xe| co)* '.self::STYLE.'\b~', $text)) {
                throw new InvalidArgumentException('Mình chưa lọc được theo dáng xe. Bạn muốn chọn theo mục đích, mức giá hoặc màu nào?');
            }
            // “Nhìn thể thao” khác với “để tập thể thao”. Không dùng cảm nhận về dáng xe làm điều kiện SQL.
            $text = preg_replace('~\b'.self::STYLE.'\b~', 'kieu dang', $text);
            $filters['phong_cach'] = 'the_thao';
        }

        $text = preg_replace('~\bdi hoc (?:va|voi|vs|kiem|\+) (?:di )?(?:lam|lm)\b~', 'di hoc va di lam', $text);
        $text = preg_replace('~\bdi lam (?:va|voi|vs|kiem|\+) (?:di )?(?:hoc|hc|hok)\b~', 'di lam va di hoc', $text);
        $text = preg_replace('~\bdi hoc (?:hay|hoac) (?:lam|lm)\b~', 'di hoc hoac di lam', $text);
        $text = preg_replace('~\bdi lam (?:hay|hoac) (?:hoc|hc|hok)\b~', 'di lam hoac di hoc', $text);
        $purpose = '(?:'.implode('|', ShoppingNeeds::PURPOSES).')';
        if (preg_match('~\b'.$purpose.' (?:hay|hoac) '.$purpose.'\b~', $text)) {
            throw new InvalidArgumentException('Bạn muốn một xe dùng được cho cả hai mục đích hay muốn ưu tiên mục đích nào trước?');
        }
        if (preg_match('~\b(?:khong|tranh|ghet)(?: thich| muon| lay| can| chon| phai| xe| de| dung de| tap| dap)* '.$purpose.'\b~', $text)) {
            throw new InvalidArgumentException('Bạn cho mình biết mục đích muốn giữ để mình lọc xe đúng hơn nhé.');
        }
    }

    public static function separateProducts(string $text): bool
    {
        $accessory = '(?:phu kien|'.implode('|', array_intersect_key(ShoppingNeeds::CATEGORIES, array_flip(CatalogVocabulary::ACCESSORIES))).')';
        $bike = '(?:xe(?= (?:va|kem|voi|vs|cung|them|hay|hoac)\b|[,+&])|xe (?:dap|di|de)|(?:tim|mua|can|chon) xe|'.implode('|', ShoppingNeeds::PURPOSES).')';
        $join = '(?:\b(?:va|kem|kem theo|voi|vs|cung|them|hay|hoac)\b|[,+&])\s*(?:(?:mua|ca|them|mot|chiec|cai|can|muon|uu tien|co|thich) )*';

        return (bool) preg_match('~\b'.$bike.'\b.*?'.$join.$accessory.'\b|\b'.$accessory.'\b.*?'.$join.'xe\b~', $text);
    }

    private static function correction(string &$text): void
    {
        // Chỉ thay một con số khi có lời đính chính rõ ràng và cả hai cùng loại, đủ đơn vị.
        $marker = '(?:a |minh |toi )?(?:nham|go nham|ghi nham|y minh la)';
        if (! preg_match('~\d(?: *[a-z]+)?[, ]+'.$marker.'\b~', $text)) {
            return;
        }
        $height = '(?:[12]m\d{1,2}|[12]\d{2} *cm|[12][.,]\d{1,2} *m)';
        $money = '(?:\d+(?:[.,]\d+)? *(?:trieu|tr\d{0,3}|cu|nghin|k))';
        foreach ([$height, $money] as $value) {
            $text = preg_replace('~(?<![\w.,+-])'.$value.'\b[, ]+'.$marker.'[, ]+(?:la )?(?='.$value.'\b)~', '', $text, 1);
        }
        if (preg_match('~\b'.$marker.'\b~', $text)) {
            throw new InvalidArgumentException('Bạn ghi lại điều kiện đúng giúp mình nhé, ví dụ “cao 175 cm, tối đa 7 triệu”.');
        }
    }
}
