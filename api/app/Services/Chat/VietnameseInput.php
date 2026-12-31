<?php

namespace App\Services\Chat;

/** Bản đọc cục bộ dùng chung cho định tuyến và lọc. Không thay nội dung lưu hay câu hỏi gửi đi. */
final class VietnameseInput
{
    // Chỉ bổ sung đơn vị khi số đã kết thúc và không có đơn vị tiền hay số đo khác.
    // Phải so trọn từ k và m để giữ đúng “cao 175 khung M” và “cao 1,75 màu đen”.
    public const IMPLICIT_HEIGHT_END = '\b(?![.,]\d|\s*(?:₫|(?:tr\d*|trieu|cu|nghin|ngan(?! sach)|k|kg|km|vnd|dong|d|cm|m|met)\b))';

    // Chỉ sửa cụm đã biết. Không tìm từ gần nhất trong tên hãng, mã hàng hay tên mẫu.
    private const ALIASES = [
        '~^(?:helo+|helloo+|helu|hen lo)\b~' => 'hello',
        '~(?<![\w-])(?:mik|mk|tui|mink)(?= (?:la|ten|cao|muon|mun|can|thich|thik|co|di|dy|tim|mua|hoi|xem|voi|nhe|duoc|dc|biet|chon|kiem|sv|hs)\b)~' => 'minh',
        '~\bb(?= (?:la ai|ten gi|co biet|giup|tu van)\b)~' => 'ban',
        '~(?<![\w-])(?:mun|muonn)(?= [a-z])~' => 'muon',
        '~(?<![\w-])(?:thik|thic|thichh|thix|thjk|ung|khoai)(?= [a-z])~' => 'thich',
        '~\b(?:uu tin|uu tein|uu tieng|uutien)\b~' => 'uu tien',
        '~\b(?:dc|duocj)(?= (?:gi|ko|khong|k|khum|nha|nhe)\b)~' => 'duoc',
        '~\b(?:dy|di|dii) (?:hok|hc|hocj|hocc|hco|hoc|hojc|hock)\b~' => 'di hoc',
        '~\b(?:dy|di|dii) (?:lm|lam|laam|lma|lamf|lamm|lam viec)\b~' => 'di lam',
        '~\b(?:di|dy) (?:phuot|phuott|phuotj|phout|phuto)\b~' => 'di phuot',
        '~\b(?:den lop|di toi truong|di (?:hoc|hoc o) truong)\b~' => 'di hoc',
        '~\b(?:(?:di )?den cong ty|di toi cho lam|di lam viec|di den cho lam)\b~' => 'di lam',
        '~\b(?:the thoa|the thaoo|thethao|the thaoj)\b~' => 'the thao',
        '~\b(?:dia hinhh|dia hnih|dia hin|diahinh)\b~' => 'dia hinh',
        '~\b(?:mu|non) (?:bh|bao hiemr)\b~' => 'mu bao hiem',
        '~\bbinh nc\b~' => 'binh nuoc',
        '~\b(?:budget|ngan sach|ngansach|cao|size|sz)(?=\d)~' => '$0 ',
        '~\b(?:ngan sachh|ngan sac|ngan sachj|ngansach|budget|hau bao|tai chinh)\b~' => 'ngan sach',
        '~\b(?:max|toi da|min|toi thieu|tam|khoang|tren|duoi)(?=\d)~' => '$0 ',
        '~\b(?:duoi[iswx]|duwois?|duio)(?= *(?:\d|tam|khoang)) *~' => 'duoi ',
        '~\b(?:khoag|khoangr|tamf)(?= \d)~' => 'khoang',
        '~\bmax(?= \d)~' => 'toi da',
        '~\bmin(?= \d)~' => 'toi thieu',
        '~(?<=\d) *(?:treo|triu|triej|trieu[jw]|trieu+u|trj|trieu dong|tr dong|trd|trieu vnd)\b~' => ' trieu',
        '~\b(?:cao|cao khoang|cao tam|chieu cao|chieu cao la|minh|em|toi|sv|hs|sinh vien|hoc sinh) \Km(\d{2})\b(?![.,]\d)~' => '1m$1',
        '~\bcao\s*(1[.,]\d{2})'.self::IMPLICIT_HEIGHT_END.'~u' => 'cao $1m',
        // “đi hok” phải được xử lý trước “hok thích”. K trong 500 k là đơn vị tiền.
        '~\bcao (?:tam |khoang )?[12]\d{2} \Kk(?= (?:thich|muon|lay|chon|can)\b)~' => 'khong',
        '~\b(\d+(?:[.,]\d+)?) +k\b~' => '$1k',
        '~(?<![\w-])(?:ko|kh|hk|khongg|khum|k|k0|h[o0]k|hem)(?= (?:thich|muon|lay|chon|can|qua|hon|vuot|phai|dung|di|mua|xe|mau|tren|duoi|co|doi|xoa|bo|reset|quen|chuyen|quay|he)\b)~' => 'khong',
        '~\bkhong (?:he |may |qua )?thich(?: lam)?\b~' => 'khong thich',
    ];

    public static function fold(string $input): string
    {
        return self::aliases(CatalogVocabulary::fold(self::disambiguate($input)));
    }

    // Bỏ dấu quá sớm sẽ biến cả “hông thích” lẫn “hồng” thành hong.
    public static function disambiguate(string $input): string
    {
        // “Trang web” và “trắng” sẽ trùng nhau sau khi bỏ dấu. Giữ cách gõ
        // không dấu “mau trang” khi người mua đã chỉ rõ đó là tên màu.
        $input = preg_replace('/(?<!màu )(?<!mau )\btrang\s+(?:web(?:site)?|chủ|chu|này|nay)\b/iu', 'website', $input);
        // Tách tiểu từ cuối câu khỏi tính từ “nhẹ” trước khi bỏ dấu.
        $input = preg_replace('/\bnhé\b/iu', 'nha', $input);
        $input = preg_replace('/\bđừng(?=\s+(?:lấy|chọn|mua|đi|đổi|xóa|quên)\b)/iu', 'không', $input);

        return preg_replace('/\b(?:hông|hong)(?=\s+(?:th[ií]ch|thi[kx]|l[aấ]y|ch[oọ]n|mu[oố]n|c[aầ]n|qu[aá]|v[uư][oợ]t|[dđ][iy]|mua)\b)/iu', 'không', $input);
    }

    public static function aliases(string $text): string
    {
        // Giữ nguyên phần thập phân, dấu phân nhóm tiền và chuỗi định danh.
        $text = preg_replace('/[,;:!?](?=[a-z])|(?<!\d)[,;:!?](?=\d)/', '$0 ', $text);
        $text = preg_replace(array_keys(self::ALIASES), array_values(self::ALIASES), $text);

        return preg_replace('/\b(?:[12]m\d{2}|\d+tr\d{1,3}),\K(?=\d+\s*(?:tr|cu|cm|m\d))/', ' ', $text);
    }
}
