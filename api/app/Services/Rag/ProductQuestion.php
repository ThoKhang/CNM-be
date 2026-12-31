<?php

namespace App\Services\Rag;

use InvalidArgumentException;

/**
 * Lọc trong phạm vi một sản phẩm đã chọn. Đối chiếu bằng chứng trước khi trả lời
 * để điểm tương đồng từ khóa không thể lấn át yêu cầu về mẫu, phiên bản hoặc thuộc tính.
 */
final readonly class ProductQuestion
{
    private const MARKETS = [
        'us' => 'US', 'usa' => 'US', 'my' => 'US', 'hoa ky' => 'US',
        'vn' => 'VN', 'viet nam' => 'VN', 'vietnam' => 'VN',
        'uk' => 'GB', 'gb' => 'GB', 'vuong quoc anh' => 'GB', 'anh' => 'GB',
        'ca' => 'CA', 'canada' => 'CA',
        'pl' => 'PL', 'ba lan' => 'PL',
        'jp' => 'JP', 'japan' => 'JP', 'nhat ban' => 'JP',
    ];

    // Khi hỏi vật liệu một bộ phận, không lấy thêm “Chất liệu” chung của xe.
    // Sau khi tách tên mẫu có thể còn “phuộc trước của … dùng vật liệu gì”.
    private const MATERIAL_SUFFIX = '(?: (?:(?:cua|tren) (?:xe )?)?(?:(?:co|bang|(?:su )?dung|(?:duoc )?lam (?:tu|bang)) )?(?:chat|vat) lieu)?';

    // Mỗi tên là một khóa có thật trong metadata. Xử lý cụm dài trước từ đơn.
    private const FIELDS = [
        'Cách chọn' => 'cach chon|chon the nao',
        'Cách dùng' => 'cach (?:su )?dung|huong dan (?:su )?dung|(?:su )?dung (?:the nao|ra sao)',
        'Thiết kế' => 'thiet ke|(?:ghi dong|tay lai) (?:thang|cong)',
        'Khung' => '(?:(?:chat|vat) lieu (?:cua )?)?khung(?: xe)?'.self::MATERIAL_SUFFIX,
        'Cỡ bánh' => '(?:(?:kich thuoc|duong kinh|co|size) )?banh(?: xe)?',
        'Giảm xóc sau' => 'giam xoc sau|phuoc sau',
        // Vật liệu phuộc và vật liệu khung có thể khác nhau trên cùng một mẫu xe.
        'Phuộc' => '(?:(?:chat|vat) lieu (?:cua )?)?(?:phuoc(?: truoc)?|giam xoc truoc)'.self::MATERIAL_SUFFIX,
        'Chất liệu' => 'chat lieu|vat lieu',
        'Phanh' => 'phanh|thang',
        'Lốp' => 'lop(?: xe)?|vo xe',
        'Líp' => 'lip',
        'Tay đề' => 'tay de|tay bam de|tay so',
        'Tay lái' => 'ghi dong|tay lai',
        'Cọc yên' => 'coc yen',
        'Dung tích' => 'dung tich(?: binh nuoc)?',
        'Kiểu mũ' => 'kieu mu',
        'Vị trí' => 'vi tri',
        'Loại bơm' => 'loai bom',
        'Khối lượng' => 'khoi luong|trong luong|nang(?: bao nhieu)?(?: gam| g)?',
        'Kích thước bình' => 'kich thuoc binh(?: nuoc)?',
        'Nắp bình' => 'nap binh|nap che|nap uong',
        'Tương thích' => 'tuong thich(?: voi)?(?: van)?|(?<!tu )(?:loai )?van(?: xe)?',
        'Hệ chỉnh' => 'he chinh|he thong dieu chinh|khoa chinh|num chinh',
        'Kết cấu' => 'ket cau|cau tao',
        'Độ sáng tối đa' => '(?:do sang|quang thong)(?: toi da)?|sang bao nhieu(?: lumen| lm)?',
        'Dung lượng pin' => 'dung luong pin|pin(?: co)? dung luong|pin',
        'Cổng sạc' => '(?:cong|kieu|dau) sac|sac bang|sac qua cong',
        'Kháng nước' => 'khang nuoc|chong nuoc',
        'Đồng hồ' => 'dong ho(?: do ap suat)?',
        'Áp suất tối đa' => 'ap suat(?: toi da)?|bom toi da bao nhieu psi|bao nhieu psi',
        'Đầu bơm' => 'dau bom',
    ];

    private const COMMON = ['em', 'anh', 'chi', 'nguoi', 'dong', 'mau', 'nam', 'doi', 'phien', 'dung', 'su', 'trang', 'bang', 'bao', 'nhieu', 'tren'];

    private const SIZING = ['cao', 'chieu', 'chon', 'mua', 'khung', 'size', 'kich', 'thuoc', 'vua', 'di', 'lay', 'ko', 'ly', 'nho', 'biet',
        'hop', 'nhat', 'khoang', 'bang', 'cm', 'xem', 'tra', 'theo', 'nao', 'cho', 'co'];

    public static function fieldNames(): array
    {
        return array_keys(self::FIELDS);
    }

    private function __construct(
        public string $type,
        private string $text,
        public ?RiderSize $measurement,
        public array $fields,
        private array $constraints = [],
    ) {}

    public static function parse(string $query, ?string $type): ?self
    {
        // Chỉ chuẩn hóa cách viết thông số, không đổi chỉ mục FULLTEXT đang lưu.
        $text = self::normalizeSpecs($query);
        if ($text === '') {
            return null;
        }
        // Áp suất tối đa của bơm không xác định được áp suất phù hợp với lốp.
        if (preg_match('/\b(?:psi|ap suat)\b/', $text)
            && preg_match('/\b(?:nen|can|khuyen nghi|de xuat|phu hop|bao nhieu la du)\b/', $text)) {
            return null;
        }
        // Các mã như DE và MA trùng với từ dừng khi bỏ dấu. Kiểm tra trước khi tách từ.
        preg_match_all('/\b(?:bản|ban|thị trường|thi truong)\s+(hoa k[yỳ]|ba lan|[a-z]{2,3})\b/iu', $query, $codes);
        foreach ($codes[1] as $code) {
            if (! isset(self::MARKETS[LocalIndex::normalize($code)])) {
                return null;
            }
        }
        try {
            $query = RiderSize::spokenHeight($query);
        } catch (InvalidArgumentException) {
            return null;
        }
        if (RiderSize::mentionsMeasurement($query)) {
            $size = RiderSize::parse($query);

            return $type === 'san_pham' || ! $size ? null : new self('bang_co', $size->remaining, $size, []);
        }
        // Giữ nghĩa “có khung gì” (vật liệu) và “cỡ khung” (kích thước).
        $chart = preg_match('/\b(?:bang co|chon co|khung nao|khung co nao|chon khung|kich thuoc khung|chieu cao|size(?! banh))\b/', $text)
            || preg_match('/\bcỡ\s+(?:xe|khung|nào|gì)\b/iu', $query)
            || ($type !== 'san_pham' && preg_match('/\bco khung$/', $text));
        if ($chart || $type === 'bang_co') {
            return $type === 'san_pham' || (! $chart && ! LocalIndex::terms($text))
                ? null : new self('bang_co', $text, null, []);
        }

        $constraints = self::constraints($query, $text);
        if ($constraints === null) {
            return null;
        }
        $fields = [];
        foreach (self::FIELDS as $key => $pattern) {
            $text = preg_replace_callback('/\b(?:'.$pattern.')\b/', function ($m) use (&$fields, $key) {
                // Giữ đặc điểm thẳng/cong để so lại với thiết kế thực tế.
                $fields[$key] = $key === 'Thiết kế' && $m[0] !== 'thiet ke' ? $m[0] : '';

                return ' ';
            }, $text);
        }

        if (! $fields && $constraints) {
            $fields = array_fill_keys(array_keys($constraints), '');
        }

        return new self('san_pham', $text, null, $fields, $constraints);
    }

    /** Trả null nếu một câu có điều kiện mâu thuẫn hoặc không thể đối chiếu. */
    private static function constraints(string $query, string &$text): ?array
    {
        // “Bánh 29 dùng lốp gì?” chỉ hỏi lốp. Cỡ bánh vẫn phải khớp đúng hồ sơ.
        $constraints = [];
        // Kiểm tra số trước khi bỏ dấu câu. Tránh lấy "29" từ "29.4" rồi
        // dùng số 4 của kích thước lốp làm bằng chứng cho phần còn thừa.
        if (preg_match('~\bb[aá]nh(?:\s+xe)?\s*:?\s+\d+(?:[.,]\d+)?c?(?:\s*inch)?\s*[/–-]\s*\d~iu', $query)
            || preg_match('/\bbanh(?: xe)? \d+(?: \d+)?c?(?: inch)? (?:hay|va|hoac|den) \d/', $text)
            || preg_match_all('/\bb[aá]nh(?:\s+xe)?\s*:?\s+(\d+(?:[.,]\d+)?c?)\b/iu', $query, $values) > 1
            || preg_match_all('/\bbanh(?: xe)? (700c|27 5|26|29)(?: inch)?\b/', $text, $wheels) > 1) {
            return null;
        }
        $rawSize = strtolower(str_replace([',', '.'], ' ', $values[1][0] ?? ''));
        if ($rawSize !== ($wheels[1][0] ?? '')) {
            return null;
        }
        if ($wheels[0]) {
            $constraints['Cỡ bánh'] = strtoupper(str_replace(' ', '.', $wheels[1][0]));
            $text = str_replace($wheels[0][0], ' ', $text);
        }
        if (preg_match_all('/\bbom (tay|san)\b/', $text, $pumps) > 1) {
            return null;
        }
        if ($pumps[0]) {
            $constraints['Loại bơm'] = $pumps[1][0] === 'tay' ? 'Bơm tay' : 'Bơm sàn';
            $text = str_replace($pumps[0][0], 'bom', $text);
        }

        return $constraints;
    }

    private static function normalizeSpecs(string $text): string
    {
        // Dấu + là một phần của tên phiên bản, ví dụ Pro+ và 1200+.
        $text = preg_replace('/(?<=[\pL\d])\s*\+/u', ' plus ', $text);
        $text = preg_replace('/(\d)\s+oz\b/iu', '$1oz', $text);

        return LocalIndex::normalize(preg_replace('/(?<=\d)\s*[x×]\s*(?=\d)/iu', 'x', $text));
    }

    /**
     * Sau khi loại đúng tên mẫu, năm, thị trường và các từ hỏi, mọi chi tiết
     * còn lại phải có bằng chứng. Không bỏ qua các từ như "Advanced" hay số hiệu.
     */
    public function accepts(array $metadata, string $evidence = ''): bool
    {
        $name = self::normalizeSpecs($metadata['ten_san_pham']);
        $brand = LocalIndex::normalize($metadata['thuong_hieu']);
        $model = str_starts_with($name, $brand.' ') ? substr($name, strlen($brand) + 1) : $name;
        // Chỉ coi “anh” là đại từ ở đầu câu gốc, trước khi bỏ tên xe.
        $text = preg_replace('/^anh (?=cao|muon|can|hoi|di|chon|dung|mua)\b/', '', $this->text);
        $edition = $metadata['tai_lieu'] ?? [];
        if (isset($edition['ma_hang'])) {
            // Đường dẫn Lezyne có thể trùng tên mẫu khác sau khi bỏ dấu câu.
            $prefix = $brand === 'lezyne' ? 'ma (?:hang )?' : '(?:ma (?:hang )?)?';
            $modelCode = self::normalizeSpecs($edition['ma_hang']);
            $text = preg_replace('/\b'.$prefix.preg_quote($modelCode, '/').'\b/', ' ', $text, 1);
        }
        $text = preg_replace('/\b(?:'.preg_quote($name, '/').'|'.preg_quote($model, '/').')\b/', ' ', $text, 1);
        if (! isset($edition['nam_mau']) && preg_match('/\b(?:doi|nam) (?:nao|gi|bao nhieu)\b/', $text)) {
            return false;
        }
        $text = trim(preg_replace('/\s+/', ' ', $text));
        preg_match_all('/\b(?:19|20)\d{2}\b/', $text, $years);
        foreach ($years[0] as $year) {
            if ((int) $year !== ($edition['nam_mau'] ?? null)) {
                return false;
            }
        }
        $text = preg_replace('/\b(?:19|20)\d{2}\b/', ' ', $text);
        // Sau bỏ dấu, “Nhật” trong tên thị trường trùng với “nhất” trong “hợp nhất”.
        $text = preg_replace('/\b(ban|thi truong) nhat(?: ban)?\b/', '$1 jp', $text);
        $marketPattern = '/\b(?:ben )?('.implode('|', array_keys(self::MARKETS)).')\b/';
        preg_match_all($marketPattern, $text, $markets);
        foreach ($markets[1] as $market) {
            if (self::MARKETS[$market] !== ($edition['thi_truong'] ?? null)) {
                return false;
            }
        }
        if (str_contains($text, 'thi truong') && ! $markets[0]) {
            return false;
        }
        $text = str_replace('thi truong', ' ', preg_replace($marketPattern, ' ', $text));

        // Chỉ bỏ cụm hỏi sau khi đã kiểm mẫu, mã, đời và thị trường. Không mở rộng
        // danh sách từ dừng của chỉ mục chung hoặc bỏ các thông số chưa xác minh.
        if ($this->fields || $this->measurement) {
            $text = trim(preg_replace('/\s+/', ' ', $text));
            $text = preg_replace('/\b(?:cho (?:toi |minh |em )?biet|(?:nho )?(?:shop )?(?:tra (?:giup|cuu)|kiem tra)|ra sao|the nao|nhu the nao)\b/', ' ', $text);
            $text = preg_replace('/\b(?:nhi|vay|chu|a)(?: (?:nhe|shop|ad))?$/', ' ', trim($text));
        }
        if ($this->measurement) {
            $text = preg_replace('/\b(?:neu|nam trong|trong bang|se|con(?= (?:co|khung|size|vua|hop|phu hop)\b))\b/', ' ', $text);
            if ($this->measurement->frame !== null) {
                $text = preg_replace('/\b(?:(?:dang )?(?:tinh|dinh) lay|(?:co )?(?:on|ok|qua nho|qua lon|qua to) khong|lai xe)\b/', ' ', $text);
            }
        } elseif ($this->fields) {
            $text = preg_replace('/\bthong so(?: ky thuat)?\b/', ' ', $text);
            if (count($this->fields) > 1) {
                $text = preg_replace('/\bcung\b/', ' ', $text);
            }
            $text = preg_replace('/\b(?:ten|kieu(?= (?:gi|nao)\b)|lap(?=\s+(?:va )?(?:gi|nao|loai|ma)\b))\b/', ' ', $text);
        }
        $allowed = $this->type === 'bang_co' ? self::SIZING : explode(' ', self::normalizeSpecs($evidence));
        if (isset($edition['thong_so_hang']) && ! isset($edition['thong_so_hang']['Cỡ bánh'])) {
            $allowed = [...$allowed, 'den', 'bom', 'mu', 'binh', 'nuoc', 'luc', 'toi', 'da', 'nhat', 'cao', 'sang', 'gam', 'g', 'lm', 'lumen', 'mah', 'psi'];
        }

        return array_diff(LocalIndex::terms($text), self::COMMON, $allowed) === [];
    }

    /** Chỉ dùng giá trị từ nguồn hiện hành đã được KnowledgeReader kiểm lại. */
    public function details(array $metadata, string $body): ?array
    {
        $available = ($metadata['tai_lieu']['thong_so_hang'] ?? []) + ($metadata['thong_so'] ?? []) + ($metadata['goi_y_bien_soan'] ?? []);
        foreach ($this->constraints as $field => $value) {
            if (($available[$field] ?? null) !== $value || ! str_contains($body, $field.': '.$value.'.')) {
                return null;
            }
        }
        $selected = [];
        foreach ($this->fields as $key => $qualifier) {
            if (! isset($available[$key]) || ($qualifier !== '' && LocalIndex::normalize($available[$key]) !== $qualifier)) {
                return null;
            }
            if (! str_contains($body, $key.': '.$available[$key].'.')) {
                return null;
            }
            $selected[$key] = $available[$key];
        }

        // Mục đích sử dụng có thể nằm trong mô tả, giá trị kỹ thuật phải ở đúng trường.
        preg_match_all('/\b(?:di hoc|di lam|di tour|tap the thao|duong nhua|duong soi|duong mon)\b/',
            LocalIndex::normalize($body), $uses);
        $evidence = implode(' ', [...array_values($selected), ...$uses[0]]);

        return $this->accepts($metadata, $evidence) ? $selected : null;
    }
}
