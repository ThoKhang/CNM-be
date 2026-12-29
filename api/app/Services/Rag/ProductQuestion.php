<?php

namespace App\Services\Rag;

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
    ];

    // Mỗi tên là một khóa có thật trong metadata. Xử lý cụm dài trước từ đơn.
    private const FIELDS = [
        'Cách chọn' => 'cach chon|chon the nao',
        'Cách dùng' => 'cach (?:su )?dung|huong dan (?:su )?dung|(?:su )?dung (?:the nao|ra sao)',
        'Thiết kế' => 'thiet ke|(?:ghi dong|tay lai) (?:thang|cong)',
        'Khung' => '(?:chat lieu |vat lieu )?khung(?: xe)?(?: bang)?(?: chat lieu| vat lieu)?',
        'Chất liệu' => 'chat lieu|vat lieu',
        'Cỡ bánh' => '(?:(?:kich thuoc|duong kinh|co|size) )?banh(?: xe)?',
        'Giảm xóc sau' => 'giam xoc sau|phuoc sau',
        'Phuộc' => 'phuoc(?: truoc)?|giam xoc truoc',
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
        'Dung lượng pin' => 'dung luong pin|pin',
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

        $fields = [];
        foreach (self::FIELDS as $key => $pattern) {
            $text = preg_replace_callback('/\b(?:'.$pattern.')\b/', function ($m) use (&$fields, $key) {
                // Giữ đặc điểm thẳng/cong để so lại với thiết kế thực tế.
                $fields[$key] = $key === 'Thiết kế' && $m[0] !== 'thiet ke' ? $m[0] : '';

                return ' ';
            }, $text);
        }

        return new self('san_pham', $text, null, $fields);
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
        $marketPattern = '/\b(?:'.implode('|', array_keys(self::MARKETS)).')\b/';
        preg_match_all($marketPattern, $text, $markets);
        foreach ($markets[0] as $market) {
            if (self::MARKETS[$market] !== ($edition['thi_truong'] ?? null)) {
                return false;
            }
        }
        if (str_contains($text, 'thi truong') && ! $markets[0]) {
            return false;
        }
        $text = str_replace('thi truong', ' ', preg_replace($marketPattern, ' ', $text));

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
