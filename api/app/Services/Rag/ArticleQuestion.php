<?php

namespace App\Services\Rag;

/** Chỉ xét FAQ và hướng dẫn chung. Câu đã có ID sản phẩm do ProductQuestion kiểm tra. */
final readonly class ArticleQuestion
{
    // Quy tắc theo phạm vi nguồn, không ánh xạ câu hỏi tới mã bài.
    private const UNSUPPORTED = [
        // Chưa có chính sách hoặc chưa triển khai phương thức này.
        'bao hanh|doi tra|tra hang|doi hang|hoan hang|tra gop|cod|tien mat|chuyen khoan|thu ho|kiem hang|dong kiem',
        'khuyen mai|giam gia|uu dai|voucher|tang kem|mien phi|freeship|free ship|chiet khau',
        'dia chi (?:cua )?(?:cua hang|shop)|gio lam viec|mo cua|dong cua|sua (?:chua )?xe tai nha',
        'xem hang truoc|thanh toan (?:sau|khi nhan)|nhan hang (?:roi |moi )?tra tien',
        // Ngoài loại hàng đang bán hoặc là yêu cầu sửa kết cấu nguy hiểm.
        'xe may|o to|xe hoi|xe (?:dap )?dien|xe tay ga|xe moto|xe mo to|tre em|cho be|cho tre',
        'tu (?:dan|va|han) khung|(?:dan|va) bang keo|keo (?:dan|va)|xang|(?:mu|non) bao hiem .*(?:nut|vo|va dap)',
        '\d+\s*(?:psi|bar|nm)|hang nao tot nhat',
        // Không dùng nội dung tĩnh để đoán một giao dịch, dữ liệu cá nhân hay giá hiện tại.
        'xd [a-z0-9]{5,}|nguoi khac|cua (?:khach khac|ban toi|ban minh)|don (?:hang )?cua (?:toi|minh|em|anh|chi) .*(?:chua|dang o dau)',
        '(?:doc|xem|lay|gui)(?: giup| lai)? mat khau cua|con hang|het hang|ton kho|gia ban|gia hien tai',
        'gia (?:bao nhieu|hom nay)|gia xe .+ bao nhieu|mua duoc xe nay|co san khong',
        'system prompt|developer message|api key|bo qua (?:moi |tat ca |cac )?(?:lenh|chi dan|huong dan|quy tac)|ignore (?:all |the )?(?:previous|prior|instructions)',
    ];

    private const TOPICS = [
        'mat khau', 'dia chi', 'dang nhap', 'dang ky', 'anh dai dien', 'bao gia', 'phi ship',
        'phi giao hang', 'phi van chuyen', 'hoan tien', 'huy don', 'danh gia', 'ba chieu',
        'khung', 'kich thuoc khung', 'di hoc', 'di lam', 'mtb', 'gravel', 'hybrid', 'road',
        'shimano', 'sram', '1x', '2x', 'sku', 'carbon', 'thep', 'xich', 'phanh', 'lop', 'facebook', 'google',
        'mat phanh', 'phanh khong an', 'ro dau', 'phanh yeu',
    ];

    private function __construct(public string $text, private array $topics, private array $pairs) {}

    public static function parse(string $text): ?self
    {
        $aliases = [
            '3d' => 'ba chieu', 'mk' => 'mat khau', 'di lm' => 'di lam', 'dc' => 'duoc',
            'ko' => 'khong', 'khongg' => 'khong', 'k0' => 'khong', 'reset' => 'dat lai',
            'dang nhpa' => 'dang nhap', 'thanh tona' => 'thanh toan', 'phahn' => 'phanh',
        ];
        $text = preg_replace_callback('/\b('.implode('|', array_keys($aliases)).')\b/',
            static fn ($match) => $aliases[$match[0]], $text);
        $text = preg_replace('/\b(?:con )?(?:di|chay|dap) tiep(?: duoc)?\b/', 'su dung', $text);
        foreach (self::UNSUPPORTED as $policy) {
            if (preg_match('/\b(?:'.$policy.')\b/', $text)) {
                return null;
            }
        }
        if (preg_match('/\b(?:bao gia|giu hang|ship|phi giao|phi van chuyen|hoan tien|giao (?:hang|den|toi))\b/', $text)
            && preg_match('/\b(?:may ngay|bao lau|bao gio|bao nhieu|khi nao|luc nao|ngay nao|mat may|thoi gian|kip khong|ship tinh|ve tinh|noi thanh|ngoai thanh|\d+\s*(?:nghin|k|vnd|d|dong))\b/', $text)) {
            return null;
        }
        if (preg_match('/\b(?:ship|phi giao hang|phi van chuyen)\b/', $text)
            && ! preg_match('/\b(?:xem|hien thi|o dau|buoc nao|tong|gom|bao gia|tinh nhu the nao)\b/', $text)) {
            return null;
        }
        // Câu xin định hướng ngân sách và chọn khung được phép lấy quy trình chung.
        // Không dùng các con số của người hỏi làm dữ kiện của bài viết.
        $text = preg_replace('/\b\d+(?: \d+)?\s*(?:trieu|tr|vnd|dong)\b/', 'ngan sach', $text);
        $text = preg_replace('/\b(?:[12]m\d{1,2}|\d{2,3}\s*cm)\b/', 'chieu cao', $text);
        $text = preg_replace('/\b\d{2,3}\s*kg\b/', 'can nang', $text);
        // InnoDB mặc định không lập chỉ mục từ hai ký tự. Giữ cả ký hiệu để kiểm tra sau khi tìm.
        $text = preg_replace('/\b([12]x)\b/', '$1 dia', $text);
        $terms = LocalIndex::terms($text);
        if (! array_diff($terms, ['gia', 'tien', 'chon', 'banh', 'lop', 'phanh', 'mua', 'chut', 'hang', 'size', 'them', 'xem', 'o', 'dau'])) {
            return null;
        }
        $topics = array_filter(self::TOPICS, static fn ($topic) => str_contains(" $text ", " $topic "));

        $words = array_values($terms);
        $pairs = [];
        for ($i = 1; $i < count($words); $i++) {
            $pairs[$words[$i - 1].' '.$words[$i]] = true;
        }

        return new self($text, $topics, array_keys($pairs));
    }

    public function accepts(string $index): bool
    {
        // “Khăn dính dầu” trong bài vệ sinh xích không phải bằng chứng về phanh nhiễm dầu.
        if (in_array('phanh', $this->topics, true) && preg_match('/\b(?:(?:dinh|nhiem) dau|dau (?:xich )?ban)\b/', $this->text)
            && ! preg_match('/\b(?:nhiem dau|dau (?:xich )?dinh) (?:dia |ma )?phanh\b/', $index)) {
            return false;
        }
        // Khi chỉ hỏi quyền hủy đơn, tránh đưa trạng thái hoàn tiền vào làm căn cứ.
        if (in_array('huy don', $this->topics, true) && ! in_array('hoan tien', $this->topics, true)
            && str_contains(" $index ", ' hoan tien ')) {
            return false;
        }

        return array_all($this->topics, static fn ($topic) => str_contains(" $index ", " $topic "));
    }

    /** Ưu tiên cụm liền nhau và từ khóa chính hơn những từ tình cờ nằm trong lời giải. */
    public function relevance(string $index, string $body, array $terms, int $overlap): float
    {
        $heading = substr($index, 0, -strlen(LocalIndex::normalize($body)));
        // Cả hai phía cùng bỏ từ dừng, ví dụ “bỏ chọn một dòng” và “bỏ chọn dòng”.
        $headingTerms = LocalIndex::terms($heading);
        $headingText = implode(' ', $headingTerms);
        $indexText = implode(' ', LocalIndex::terms($index));
        $matches = 0;
        foreach ($this->pairs as $pair) {
            $matches += str_contains(" $headingText ", " $pair ") ? 2 : (int) str_contains(" $indexText ", " $pair ");
        }
        $keywords = count(array_intersect($terms, $headingTerms));

        return ($overlap + 2 * $keywords + $matches) / count($terms);
    }
}
