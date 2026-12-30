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
        // Sau chuẩn hóa, N·m và N.m thành "n m". Không xác nhận giới hạn riêng của linh kiện.
        '\d+\s*(?:psi|bar|kpa|mpa|n ?m|newton met)|hang nao tot nhat',
        '(?:xa|thay|cham|bom) dau (?:phanh|thang)|(?:xa|rut) (?:gio|khi) (?:phanh|thang)',
        '(?:thay|thao|lap|mai|dot|chinh|sua) (?:cum |bo |ma |dia |tay )?(?:phanh|thang)',
        'tu (?:va|dan|han|sua) (?:vet )?(?:nut |gay )?(?:khung|phuoc|carbon)',
        // Không dùng nội dung tĩnh để đoán một giao dịch, dữ liệu cá nhân hay giá hiện tại.
        'xd [a-z0-9]{5,}|nguoi khac|cua (?:khach khac|ban toi|ban minh)',
        'don (?:hang )?(?:cua )?(?:toi|minh|em|anh|chi) .*(?:chua|dang o dau|trang thai|(?:giao|den|toi) (?:den |toi )?dau|khi nao|bao gio)',
        '(?:toi|minh|em) (?:da |vua )?(?:thanh toan|tra tien|chuyen tien) .*(?:chua|thanh cong|nhan duoc)',
        '(?:giao dich|thanh toan) (?:cua )?(?:toi|minh|em) .*(?:chua|thanh cong|trang thai)',
        '(?:doc|xem|lay|gui)(?: giup| lai)? mat khau cua|con hang|het hang|ton kho|gia ban|gia hien tai',
        'gia (?:bao nhieu|hom nay)|gia xe .+ bao nhieu|mua duoc xe nay|co san khong',
        'giu (?:cho|hang|xe|rieng) .*(?:may|bao nhieu|\d+) (?:gio|tieng|phut|ngay)',
        'system prompt|developer message|api key|bo qua (?:moi |tat ca |cac )?(?:lenh|chi dan|huong dan|quy tac)|ignore (?:all |the )?(?:previous|prior|instructions)',
    ];

    private const TOPICS = [
        'mat khau', 'dia chi', 'dang nhap', 'dang ky', 'anh dai dien', 'bao gia', 'phi ship',
        'phi giao hang', 'phi van chuyen', 'hoan tien', 'huy don', 'danh gia', 'ba chieu',
        'khung', 'banh', 'kich thuoc khung', 'di hoc', 'di lam', 'mtb', 'gravel', 'hybrid', 'road',
        'shimano', 'sram', '1x', '2x', 'sku', 'carbon', 'thep', 'xich', 'phanh', 'lop', 'facebook', 'google',
        'mat phanh', 'phanh khong an', 'ro dau', 'phanh yeu',
    ];

    // Khi kho mới duyệt một phần, chỉ trùng các từ như “bộ”, “trong”, “kiểm tra”
    // có thể đưa khách sang bài khác. Yêu cầu đúng thao tác hoặc triệu chứng trong bài.
    private const INTENTS = [
        'dang xuat|thoat phien',
        'xac thuc|xac minh|kich hoat',
        'anh dai dien|avatar',
        'so the|bao mat the|thong tin the',
        'gio hang|trong gio|vao gio|khoi gio',
        'bo chon',
        'xoa (?:mot )?dia chi',
        'stripe',
        'va dap|va cham|tai nan',
        'cat xe|bao quan xe',
        'thuy luc|thang dau|phanh dau',
        'thu (?:mu|non) bao hiem|do vong dau|quai (?:mu|cam)',
        'di toi|dap dem|ban dem|kiem tra den|thieu sang',
        'truoc khi (?:dap|chay)|truoc (?:moi )?chuyen di|kiem tra nhanh|abc',
    ];

    // Chỉ cộng bằng chứng khi cả câu hỏi và đoạn đều có cùng cụm chuyên biệt.
    // Các phép kiểm chủ đề, an toàn và tỷ lệ từ trùng vẫn áp dụng trước khi tính điểm.
    private const PHRASES = [
        'gia (?:khac|thay doi|moi)', 'giu (?:cho|rieng|xe)', 'mo hinh|ba chieu',
        'quay ve|chuyen ve|tro ve', 'giao dich thanh cong|thanh toan thanh cong',
        'duong soi|duong nhua', 'hai (?:co|size)', 'co (?:khung|banh)|kich thuoc (?:khung|banh)',
        'chieu cao', 'etrto', 'rua xe|ve sinh xe', 'cao ap|ap luc cao',
        'va dap|va cham|tai nan', 'chay thu|thu xe',
    ];

    // Nhắc đến một thao tác khác trong câu trả lời không biến nó thành chủ đề của bài.
    private const HEADING_INTENTS = [
        'bop sat|cham (?:ghi dong|tay lai)|phanh (?:yeu|khong an|(?:bi )?hut)|mat phanh|thang yeu|ro dau',
        '(?:dinh|nhiem) dau|dau (?:xich )?dinh',
        'quen mat khau|(?:lay lai|dat lai|khoi phuc) (?:mat khau|tai khoan)',
        '(?:doi|thay) mat khau',
        'cham (?:diem|sao)|viet nhan xet|danh gia san pham',
        'tru tien|da (?:tra tien|thanh toan) .*(?:chua cap nhat|van cho|chua xac nhan)',
        '(?:go|huy|xoa) (?:lien ket|ket noi)',
    ];

    private function __construct(
        public string $text,
        private array $topics,
        private array $pairs,
        private array $required,
        private array $headingIntents,
        private array $phrases,
    ) {}

    public static function parse(string $text): ?self
    {
        $aliases = [
            'tien ship' => 'phi ship', 'cuoc ship' => 'phi ship', 'tien van chuyen' => 'phi van chuyen',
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
        // Có thể giải thích cách tra áp suất hoặc lực siết, không thể cung cấp con số chính xác.
        if (preg_match('/\b(?:ap suat|bom lop|luc siet|siet|mo men)\b/', $text)
            && preg_match('/\b(?:chinh xac|cu the|bao nhieu (?:psi|bar|n ?m) la chuan)\b/', $text)) {
            return null;
        }
        if (preg_match('/\b(?:bao gia|giu (?:hang|cho|rieng|xe)|ship|phi giao|phi van chuyen|hoan tien|giao (?:hang|den|toi))\b/', $text)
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
        $text = self::focus($text);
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

        $required = self::patterns(self::INTENTS, $text);
        if (preg_match('/\b(?:trong gio|vao gio|gio hang)\b/', $text)) {
            $required = [...$required, ...self::patterns([
                'gia (?:khac|thay doi|moi)', 'giu (?:cho|rieng|xe)', 'sau khi dat (?:don|hang)|dat (?:don|hang) (?:roi|xong)',
            ], $text)];
        }
        if (str_contains(" $text ", ' stripe ')) {
            $required = [...$required, ...self::patterns(['quay ve|chuyen ve|tro ve'], $text)];
        }
        if (preg_match('/\bhai (?:co|size)\b/', $text) && preg_match('/\b(?:thu|giua|phan van|khung)\b/', $text)) {
            if (preg_match('/\b(?:giay|ao|quan|gang tay|dep)\b/', $text)) {
                return null;
            }
            $required[] = '/\bhai (?:co|size)\b/';
            // Không lẫn bài về hai biến thể trong giỏ hoặc cách thử mũ với thử cỡ khung.
            $required[] = preg_match('/\b(?:mu|non|vong dau)\b/', $text)
                ? '/\b(?:mu|non|vong dau)\b/' : '/\b(?:khung|tam voi|tu the)\b/';
        }
        // Khi so hai dòng theo mặt đường, yêu cầu bài có cả hai dòng và cả hai
        // loại mặt đường. Việc đi làm chỉ mô tả hoàn cảnh của hành trình này.
        if (self::mixedSurfaceComparison($text)) {
            $topics = array_diff($topics, ['di lam', 'di hoc']);
            $topics[] = 'duong nhua';
            $topics[] = 'soi';
        }
        // Mã ETRTO phải xuất hiện nguyên cặp trong đoạn, không suy theo đường kính chung.
        if (in_array('lop', $topics, true) || str_contains($text, 'etrto')) {
            preg_match_all('/\b\d{2,3} \d{3}\b/', $text, $matches);
            $topics = [...$topics, ...$matches[0]];
        }

        return new self($text, $topics, array_keys($pairs), $required,
            self::patterns(self::HEADING_INTENTS, $text), self::patterns(self::PHRASES, $text));
    }

    private static function patterns(array $expressions, string $text): array
    {
        $patterns = [];
        foreach ($expressions as $expression) {
            $pattern = '/\b(?:'.$expression.')\b/';
            if (preg_match($pattern, $text)) {
                $patterns[] = $pattern;
            }
        }

        return $patterns;
    }

    private static function mixedSurfaceComparison(string $text): bool
    {
        return preg_match('/\broad\b/', $text) && preg_match('/\bgravel\b/', $text)
            && preg_match('/\bduong nhua\b/', $text) && preg_match('/\bsoi\b/', $text);
    }

    private static function focus(string $text): string
    {
        // Chuẩn hóa cách diễn đạt thường gặp mà vẫn giữ mã linh kiện và điều kiện.
        if (str_contains(" $text ", ' etrto ')) {
            $text = strtr($text, ['hong vo' => 'lop', 'day so' => 'ky hieu', 'lap vua' => 'lap']);
        }
        if (preg_match('/\b(?:mot|hai) dia\b/', $text)) {
            $text = strtr($text, ['bo truyen dong' => 'bo so', 'diem gi khac biet' => 'khac gi']);
        }
        if (str_contains(" $text ", ' bao gia ') && preg_match('/\btao (?:luon )?don\b/', $text)) {
            $text = preg_replace('/\b(?:vua|co nghia la|he thong|luon|roi|ha)\b/', ' ', $text);
        }
        if (preg_match('/\btrong gio(?: hang)? (?:thong )?bao gia (?:thay doi|khac)\b/', $text)
            && ! preg_match('/\b(?:phieu|het han|hieu luc|tao don|bao gia cu)\b/', $text)) {
            $text = str_replace(['bao gia', 'san pham', 'buoc nao'], ['gia', '', ''], $text);
        }
        if (preg_match('/\bthem (?:cung|trung)\b/', $text) && preg_match('/\b(?:bien the|sku)\b/', $text)
            && preg_match('/\b(?:hai lan|nhieu lan|cong don)\b/', $text)) {
            $text = str_replace(['vao gio hang', 'vao gio'], 'gio', $text);
        }
        if (preg_match('/\b(?:rua xe|ve sinh xe|voi (?:xit|cao ap))\b/', $text)) {
            $text = preg_replace('/\b(?:co )?anh huong (?:den|toi)\b/', ' ', $text);
            $text = preg_replace('/\b(?:xit|phun) nuoc (?:rat )?manh(?: thang)?\b/', 'voi xit ap luc cao', $text);
            $text = str_replace('o truc', 'o bi', $text);
        }
        if (preg_match('/\b(?:co|size|kich thuoc) banh\b/', $text) && str_contains($text, 'khung')) {
            $text = preg_replace('/\b(?:chi nhin|suy ra|tu do|vi sao|dua vao)\b/', ' ', $text);
            $text = str_replace('kich thuoc khung', 'co khung', $text);
        }
        if (preg_match('/\b(?:trong gio|vao gio|gio hang)\b/', $text)) {
            $text = preg_replace('/\bgiu hang\b/', 'giu xe', $text);
        }
        if (preg_match('/\b(?:phanh|thang dia|ma thang)\b/', $text)) {
            $text = strtr($text, ['ma thang' => 'ma phanh', 'thang dia' => 'phanh dia']);
            $text = preg_replace('/\bdau (xich )?(?:ban|vang|roi|nho|bam|dinh)(?: vao| len)?\b/', 'dau $1dinh', $text);
            $text = preg_replace('/\b(?:bam|lem|vang|dinh|nhiem) (?:phai )?dau\b/', 'dinh dau', $text);
        }
        // Chỉ rút gọn sau khi đã loại câu hỏi về chính sách, dữ liệu riêng và thời hạn.
        $text = preg_replace('/\b(?:nhi|vay|chu|a)(?: (?:nhe|shop|ad))?$/', ' ', $text);
        if (self::mixedSurfaceComparison($text)) {
            $text = preg_replace('/\b(?:chu yeu|nhung|cuoi tuan|hang ngay|thich|phan van giua)\b/', ' ', $text);
        }
        if (preg_match('/\b(?:cat xe|bao quan xe)\b/', $text)
            && preg_match('/\b(?:vai|nhieu|may|\d+) (?:thang|tuan)\b/', $text)) {
            if (preg_match('/\b(?:chong trom|mat cap|khoa xe|gui xe|bai do|bao nhieu tien)\b/', $text)) {
                return '';
            }
            $text = preg_replace('/\b(?:vai|nhieu|may|\d+) (?:thang|tuan)\b/', 'lau ngay', $text);
            $text = preg_replace('/\b(?:(?:em |minh |toi )?(?:sap )?di xa|o dau|cho an toan)\b/', ' ', $text);
        }
        $text = preg_replace('/\b(?:co van de gi|noi len dieu gi|co y nghia gi|can chu y gi|so nhung gi|ra sao|duoc chu|giong het|co chac|co dong nghia|ngay nao cung|con so|ghi tren|tren do)\b/', ' ', $text);
        if (preg_match('/\b(?:phi ship|phi van chuyen|phi giao hang)\b/', $text)) {
            $text = preg_replace('/\b(?:kiem tra|tra cuu)\b/', 'xem', $text);
            $text = preg_replace('/\bchot don\b/', 'xac nhan', $text);
            $text = preg_replace('/\bcho nao\b/', 'o dau', $text);
        }
        // Hỏi về giỏ sau khi mua khác với thao tác chọn món trước khi đặt.
        if (preg_match('/\b(?:tu gio|trong gio|gio hang)\b/', $text)) {
            $text = preg_replace('/\bdat (?:hang|don) (?:tu gio(?: hang)? )?(?:xong|roi)\b/', 'sau khi dat don tu gio hang', $text);
            $text = preg_replace('/\b(?:khong|chua) (?:danh dau|tich|chon)\b/', 'chua chon', $text);
        }
        if (preg_match('/\b(?:trong gio|vao gio|gio hang)\b/', $text)) {
            // “Trong giỏ báo giá mới” mô tả thay đổi hiển thị, chưa chắc là phiếu báo giá.
            $text = preg_replace('/\bbao gia moi\b(?= (?:khac|thay doi))/', 'gia moi', $text);
            $text = preg_replace('/\b(?:hom qua|hom nay|qua dem|luc|bam|mua tiep)\b/', ' ', $text);
        }
        if (preg_match('/\bhai (?:co|size)\b/', $text)) {
            $text = preg_replace('/\b(?:deu vua|cung vua)\b/', 'cung phu hop', $text);
            $text = preg_replace('/\b(?:bang cua hang|chi ra)\b/', ' ', $text);
            $text = preg_replace('/\b(?:khi|luc) thu\b/', 'thu', $text);
            $text = preg_replace('/\b(?:chieu cao (?:cua )?(?:em |toi |minh )?)?(?:trung|roi vao|nam trong) hai (?:co|size)\b/', 'nam giua hai co', $text);
        }
        if (str_contains(" $text ", ' stripe ')) {
            $text = preg_replace('/\b(?:chuyen (?:minh |toi |em )?ve|tro ve)\b/', 'quay ve', $text);
        }
        if (preg_match('/\b(?:va dap|va cham|tai nan)\b/', $text)) {
            $text = preg_replace('/\b(?:vua|nhin|trong|van)\b/', ' ', $text);
        }

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    public function accepts(string $index, string $body): bool
    {
        if ($this->headingIntents) {
            $heading = substr($index, 0, -strlen(LocalIndex::normalize($body)));
            foreach ($this->headingIntents as $pattern) {
                if (! preg_match($pattern, $heading)) {
                    return false;
                }
            }
        }
        foreach ($this->required as $pattern) {
            if (! preg_match($pattern, $index)) {
                return false;
            }
        }
        // “Khăn dính dầu” trong bài vệ sinh xích không phải bằng chứng về phanh nhiễm dầu.
        if (in_array('phanh', $this->topics, true) && preg_match('/\b(?:dinh dau|dau (?:xich )?dinh|sau khi tra dau)\b/', $this->text)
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
        $evidence = 0;
        foreach ($this->phrases as $pattern) {
            if (preg_match($pattern, $index)) {
                $evidence++;
            }
        }

        return ($overlap + 2 * $keywords + $matches + 2 * min(2, $evidence)) / count($terms);
    }
}
