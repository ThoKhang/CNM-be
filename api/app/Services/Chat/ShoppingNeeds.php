<?php

namespace App\Services\Chat;

use App\Services\Rag\RiderSize;
use InvalidArgumentException;

final readonly class ShoppingNeeds
{
    private const BUDGET = ['gia_tu', 'gom_gia_tu', 'gia_den', 'gom_gia_den', 'gia_mong_muon'];

    private const COLORS = ['mau_sac', 'uu_tien_mau_sac', 'loai_tru_mau_sac'];

    public const CATEGORIES = [
        'mu-bao-hiem' => 'mu bao hiem|non bao hiem|mu xe dap',
        'binh-nuoc' => 'binh nuoc|binh dung nuoc',
        'bom-xe' => 'bom tay|bom san|bom xe|may bom',
        'den-xe' => 'lamp|den xe|den truoc|den sau',
        'dia-hinh' => 'mtb|mountain bike|dia hinh',
        'duong-truong' => 'road(?: bike)?|duong truong|xe dua',
        'gravel' => 'gravel',
        'do-thi' => 'do thi|hybrid|xe pho|city bike',
    ];

    public const PURPOSES = [
        'di_hoc' => 'di hoc|den truong',
        'di_lam' => 'di lam|di lm|di cong ty|di lai hang ngay',
        'duong_mon' => 'duong mon|duong rung|dat da|leo nui',
        'di_tour' => 'di tour|touring|di phuot|duong soi',
        'toc_do' => 'toc do|dua xe',
        'the_thao' => 'the thao|tap luyen|tap the duc',
    ];

    public function __construct(private CatalogVocabulary $names) {}

    public function parse(string $input, array $previous = [], bool $refining = false): array
    {
        $text = CatalogVocabulary::fold(VietnameseInput::disambiguate($input));
        if (preg_match('/\b(?:(?:cho|tang) (?:con|be)|tre em|xe dien|xe dap dien|xe may|xe hoi|o to)\b/', $text)) {
            throw new InvalidArgumentException('Bạn cần xe cho ai và loại xe nào? Mình chưa xác minh được cấu hình phù hợp cho nhu cầu này.');
        }
        $sku = self::sku($text);
        $text = VietnameseInput::aliases($text);
        // Thị trường trong tài liệu tham khảo chưa xác nhận xuất xứ của từng SKU bán ra.
        // Tách SKU trước để mã như ABC-US-M không bị coi là điều kiện thị trường.
        if (preg_match('/\b(?:thi truong|xuat xu|nhap khau|ma hang san xuat|ban quoc te|ban noi dia|phien ban (?:nuoc|cho))\b/', $text)
            || preg_match('/\b(?:us|usa|my|hoa ky|vn|viet nam|vietnam|uk|gb|vuong quoc anh|canada|pl|ba lan|eu|jp)\b/', $text)
            || preg_match('/\bban (?:anh|ca|duc|phap|nhat|uc|han|thai|trung|dai loan|chau au|singapore)\b/', $text)
            || preg_match('/\b[Bb]ản\s+(?!(?:XS|XL|XXL|ML|MTB)\b)[A-Z]{2,3}\b/u', $input)) {
            throw new InvalidArgumentException('Mình chưa có dữ liệu thị trường của từng SKU. Bạn muốn xem các mẫu trong cửa hàng hay nhờ nhân viên xác nhận phiên bản?');
        }
        if ($sku !== null) {
            if (preg_match('/\b(?:cong dung|dung (?:de|cho)|muc dich|danh cho|hop voi|di hoc|di lam)\b/', $text)) {
                throw new InvalidArgumentException('Bạn hỏi riêng công dụng của một mã SKU hoặc giá và tình trạng bán để mình kiểm tra đúng thông tin nhé.');
            }
            if (preg_match('/\b(?:duoi|tren|trieu|toi da|size|khung|banh|mau|cao|so sanh|gia tu|black|red|xanh|trang|thong so|chat lieu|phu hop|thich|loai tru|tru|uu tien|re hon)\b|\d/', $text)) {
                throw new InvalidArgumentException('Bạn muốn tra giá và tình trạng của một mã SKU hay lọc xe theo điều kiện?');
            }

            return ['ma_sku' => $sku];
        }
        $text = ShoppingLanguage::normalize($text);
        $text = ShoppingLanguage::restart($text);
        $carry = $this->carryOver($text);
        $reset = $this->removeCriteria($text, $previous);
        $context = [];
        $reset = RidingContext::extract($text, $previous, $context) || $reset;
        $filters = $this->names->extract($text) + $context;
        ShoppingClauses::extract($text, $filters);
        if (preg_match('/\b3d\b/', $text)) {
            $soft = preg_match('/\b(?:uu tien|thich) (?:xe )?(?:co )?(?:mo hinh )?3d\b/', $text);
            unset($previous['co_3d'], $previous['uu_tien_3d']);
            $filters[$soft ? 'uu_tien_3d' : 'co_3d'] = true;
            $text = preg_replace('/\b3d\b/', ' ', $text);
        }
        $text = trim(preg_replace('/\s+/', ' ', $text));
        $this->productType($text, $filters, $previous, $carry);
        if (isset($filters['uu_tien_thuong_hieu']) || isset($filters['thuong_hieu']) || isset($filters['loai_tru_thuong_hieu'])) {
            $exclude = array_unique([...($previous['loai_tru_thuong_hieu'] ?? []), ...($filters['loai_tru_thuong_hieu'] ?? [])]);
            $exclude = array_values(array_diff($exclude, $filters['thuong_hieu'] ?? [], $filters['uu_tien_thuong_hieu'] ?? []));
            unset($previous['loai_tru_thuong_hieu']);
            if (isset($filters['thuong_hieu']) || isset($filters['uu_tien_thuong_hieu'])) {
                unset($previous['mau_xe'], $previous['thuong_hieu'], $previous['uu_tien_thuong_hieu']);
            } else {
                foreach (['thuong_hieu', 'uu_tien_thuong_hieu'] as $key) {
                    if (isset($previous[$key])) {
                        $previous[$key] = array_values(array_diff($previous[$key], $exclude));
                        if (! $previous[$key]) {
                            unset($previous[$key]);
                        }
                    }
                }
            }
            if ($exclude) {
                $filters['loai_tru_thuong_hieu'] = $exclude;
            }
        } elseif (isset($filters['mau_xe'])) {
            unset($previous['mau_xe'], $previous['thuong_hieu'], $previous['uu_tien_thuong_hieu']);
        }
        if (preg_match('/\b(?:so sanh|so voi|vs|tot hon)\b/', $text)
            && count($filters['mau_xe'] ?? []) !== 2) {
            throw new InvalidArgumentException('Bạn muốn so sánh hai mẫu nào? Hãy ghi đủ tên từng mẫu.');
        }

        $this->dimensions($text, $filters);
        $filters += ShoppingBudget::revise($text, $previous);
        if (preg_match('/\d|\b(?:trieu|usd|eur|nghin|doi \w+ tr)\b|[$€]/u', $text)) {
            throw new InvalidArgumentException('Mình chưa rõ con số hoặc tên mẫu. Bạn ghi ngân sách kèm đơn vị, cỡ bánh hoặc chiều cao kèm cm nhé.');
        }
        ShoppingPreferences::extract($text, $filters, $previous);
        if (preg_match('/\b(?:lamp|den) (truoc|sau)\b/', $text, $position)) {
            $filters['vi_tri'] = $position[1] === 'truoc' ? 'Đèn trước' : 'Đèn sau';
        }
        if (preg_match('/\bbom (tay|san)\b/', $text, $pump)) {
            $filters['loai_bom'] = $pump[1] === 'tay' ? 'Bơm tay' : 'Bơm sàn';
        }
        if (ShoppingLanguage::differentRider($text) && ! isset($filters['chieu_cao_cm']) && ($filters['nhom'] ?? '') !== 'phu-kien') {
            throw new InvalidArgumentException('Người đi xe cao bao nhiêu và chủ yếu đi đâu? Mình sẽ dùng số đo của người đó.');
        }
        if (! $filters && ! $reset && ! $refining
            && ! ($previous && ShoppingFilters::group($previous) === 'xe-dap' && ShoppingLanguage::asksAboutStyle($text))) {
            throw new InvalidArgumentException(BikeAdvice::question($previous) ?: 'Bạn muốn thay đổi điều kiện nào hoặc hỏi thêm về xe nào?');
        }
        $result = $filters + $previous;
        if ($result === ['nhom' => 'xe-dap'] && preg_match('/\b(?:doi|chuyen) (?:sang|qua)\b/', $text)) {
            return $result;
        }
        if (! array_diff_key($result, ['nhom' => true]) && ($result['nhom'] ?? '') !== 'phu-kien') {
            if ($reset) {
                return [];
            }
            throw new InvalidArgumentException(BikeAdvice::question($result));
        }
        if (($result['nhom'] ?? '') === 'phu-kien' && array_intersect_key($result, array_flip(['chieu_cao_cm', 'kich_thuoc_khung', 'kich_thuoc_banh']))) {
            throw new InvalidArgumentException('Bạn cho biết tên phụ kiện cần xem. Bảng cỡ xe chỉ dùng cho xe đạp.');
        }

        if (! ShoppingFilters::valid($result)) {
            throw new InvalidArgumentException('Các điều kiện chưa khớp. Bạn cho mình biết điều kiện mới muốn giữ nhé.');
        }

        return $result;
    }

    private function removeCriteria(string &$text, array &$previous): bool
    {
        // "Bỏ màu" gỡ lọc, còn "bỏ màu đen" loại đúng màu đó.
        $text = preg_replace('~\b(?:bo|xoa) mau (?=(?:'.implode('|', array_keys(ShoppingPreferences::COLORS)).')\b)~', 'loai tru mau ', $text);
        $remove = [
            'gia toi thieu|muc san|gia san' => ['gia_tu', 'gom_gia_tu'],
            'gia toi da|muc tran|gia tran' => ['gia_den', 'gom_gia_den', 'gia_mong_muon'],
            'gia|ngan sach' => [...self::BUDGET, 'gia_re_nhat'],
            'mau sac|mau' => self::COLORS, 'khung|co khung|size' => ['kich_thuoc_khung'],
            'chieu cao' => ['chieu_cao_cm'], 'co banh|banh' => ['kich_thuoc_banh'],
            'hang|thuong hieu' => ['thuong_hieu', 'uu_tien_thuong_hieu', 'loai_tru_thuong_hieu'], '3d' => ['co_3d', 'uu_tien_3d'],
            'kieu dang|phong cach' => ['phong_cach'],
            'muc dich' => ['muc_dich'], 'chat lieu' => ['chat_lieu', 'uu_tien_chat_lieu', 'loai_tru_chat_lieu'],
        ];
        $text = preg_replace('/\b(?:khong gioi han (?:gia|ngan sach)|moi muc gia)\b/', 'bo gia', $text);
        $text = preg_replace('/\b(?:mau nao cung duoc|tat ca mau)\b/', 'bo mau', $text);
        $changed = false;
        foreach ($remove as $names => $keys) {
            $text = preg_replace('~\b(?:bo|xoa) (?:gioi han |loc )?(?:'.$names.')\b~', ' ', $text, -1, $count);
            if ($count) {
                $changed = true;
                $previous = array_diff_key($previous, array_flip($keys));
            }
        }

        return $changed;
    }

    /** Tách “giữ màu và ngân sách” trước khi đọc màu, giá mới và câu phủ định. */
    private function carryOver(string &$text): array
    {
        $option = '(?:mau(?: sac)?|(?:muc )?(?:gia|ngan sach))';
        $keep = [];
        $text = preg_replace_callback("~\b(?:(khong(?: muon| can)?|dung) )?giu (?:nguyen )?($option(?: va $option)?)\b~",
            static function ($match) use (&$keep) {
                $remove = [];
                foreach (explode(' va ', $match[2]) as $option) {
                    $key = str_starts_with($option, 'mau') ? 'mau' : 'gia';
                    if ($match[1] !== '') {
                        $remove[] = 'bo '.$key;
                    } else {
                        $keep += array_fill_keys($key === 'mau' ? self::COLORS : self::BUDGET, true);
                    }
                }

                return ' '.implode(' ', $remove).' ';
            }, $text);

        return $keep;
    }

    private function productType(string $text, array &$filters, array &$previous, array $carry): void
    {
        $groups = self::matches($text, self::CATEGORIES);
        $purposes = self::matches($text, self::PURPOSES);
        $category = $groups[0] ?? null;
        $accessory = preg_match('/\bphu kien\b/', $text) || in_array($category, CatalogVocabulary::ACCESSORIES, true);
        $type = $filters['nhom'] ?? null;
        if ($accessory && ShoppingClauses::separateProducts($text)) {
            throw new InvalidArgumentException('Bạn muốn xem xe hay phụ kiện trước? Cho mình biết ngân sách riêng của món đó để mình lọc đúng giá nhé.');
        }
        if (count($groups) > 1 || ($type === 'xe-dap' && $accessory)
            || (array_intersect_key($filters, array_flip(['phong_cach', 'boi_canh_di_xe', 'quang_duong_km'])) && ($accessory || $type === 'phu-kien'))
            || ($accessory && $category && ! in_array($category, CatalogVocabulary::ACCESSORIES, true))
            || ($type === 'phu-kien' && $category && ! $accessory)) {
            throw new InvalidArgumentException('Bạn muốn xem loại sản phẩm nào trước? Mình cần một loại cho mỗi lượt lọc.');
        }
        if ($accessory || $type === 'phu-kien') {
            $type = 'phu-kien';
        } elseif ($category || $purposes || isset($filters['phong_cach']) || isset($filters['boi_canh_di_xe']) || isset($filters['quang_duong_km']) || preg_match('/\b(?:xe dap|mua xe|tim xe|can xe|(?:doi|chuyen) (?:sang|qua) (?:xem )?xe)\b/', $text)) {
            $type = 'xe-dap';
        }
        if ($type) {
            $filters['nhom'] = $type;
        }
        // Giá thuộc từng nhóm. Màu khách đã chọn là sở thích chung (S034),
        // trừ khi bắt đầu tìm rẻ nhất trên toàn trang hoặc đã yêu cầu bỏ màu.
        $siteWide = $type === 'phu-kien' && ShoppingPreferences::cheapest($text)
            && preg_match('/\b(?:web|website|toan (?:shop|cua hang))\b/', $text);
        if ($type && ($type !== ShoppingFilters::group($previous) || $siteWide)) {
            if (! $siteWide) {
                $carry += array_fill_keys(self::COLORS, true);
            }
            $previous = array_intersect_key($previous, $carry);
        } elseif (isset($filters['mau_xe']) && $filters['mau_xe'] !== ($previous['mau_xe'] ?? [])
            && preg_match('/\b(?:doi|chuyen)(?: model| xe)? (?:sang|qua)\b/', $text)
            && ! preg_match('/\bgiu (?:nguyen )?(?:khung|size|co khung)\b/', $text)) {
            // Một ký hiệu khung chưa chắc có cùng ý nghĩa ở mẫu khác.
            unset($previous['kich_thuoc_khung']);
        }
        if ($type === 'phu-kien') {
            unset($previous['boi_canh_di_xe'], $previous['quang_duong_km'], $previous['phong_cach'], $previous['chieu_cao_cm'], $previous['kich_thuoc_khung'], $previous['kich_thuoc_banh'], $previous['muc_dich']);
        } elseif ($purposes) {
            $adding = preg_match('/\b(?:them|cung|ngoai ra|ket hop|kiem|con di|ca di|va di|cuoi tuan(?: con)? (?:di|dap|the thao|tap))\b/', $text)
                && ! preg_match('/\b(?:chi|thay vi|doi sang|chuyen sang|thay bang)\b/', $text);
            $filters['muc_dich'] = $adding
                ? array_values(array_unique([...($previous['muc_dich'] ?? []), ...$purposes]))
                : $purposes;
        }
        if ($category || isset($filters['mau_xe']) || $accessory) {
            unset($previous['mau_xe'], $previous['danh_muc'], $previous['vi_tri'], $previous['loai_bom']);
        }
        if ($category) {
            $filters['danh_muc'] = $category;
        }
    }

    private const SKU = '/\b(?:sku\b\s*[:#]?\s*([a-z0-9][a-z0-9_.-]{1,79})|([a-z0-9]+(?:-[a-z0-9]+){1,6}-?))(?=$|[\s?!,;:]|\.(?:\s|$))/';

    // Mã ngắn chỉ đứng riêng để tránh đọc tên mẫu xe, chiều cao hoặc giá thành mã hàng.
    private const PREFIX = '/^(?!(?:velo|mtb|road)\d)([a-z]{2,8}\d{1,6}-?)[?.!]*$/D';

    public static function mentionsSku(string $input): bool
    {
        $text = CatalogVocabulary::fold($input);

        return (bool) preg_match(self::SKU, $text) || (bool) preg_match(self::PREFIX, $text);
    }

    /** Chỉ nhận câu hỏi công dụng trọn vẹn sau khi tách đúng một mã. */
    public static function skuPurpose(string $input): ?array
    {
        $text = CatalogVocabulary::fold($input);
        if (! preg_match(self::SKU, $text)) {
            return null;
        }
        try {
            $sku = self::sku($text);
        } catch (InvalidArgumentException) {
            return null;
        }
        if ($sku === null || str_starts_with($sku, 'XD-')) {
            return null;
        }
        $rest = trim(preg_replace('/\s+/', ' ', $text), ' ,.!?');
        $rest = preg_replace('/^(?:cho (?:minh|toi) (?:hoi|biet) )?(?:xe |model |ma )?/', '', $rest);
        $rest = preg_replace('/ (?:cua(?: xe| model| ma)?|xe|model|ma)$/', '', $rest);
        if (preg_match('/^(?:co )?('.implode('|', self::PURPOSES).') (?:duoc|on|tot) (?:khong|ko|k)$/D', $rest, $match)) {
            $rest = 'phu hop '.$match[1].' khong';
        }
        $intent = KnowledgeIntent::parse($rest);
        if (preg_match('/^(?:dung (?:de )?lam gi|cong dung(?: la gi)?|muc dich su dung(?: la gi)?|phu hop voi doi tuong nao)$/D', $rest)) {
            $intent = 'mo_ta';
        }

        return $intent === 'mo_ta' || ($intent && KnowledgeIntent::purpose($intent))
            ? [$sku, $intent] : null;
    }

    private static function sku(string &$text): ?string
    {
        if (preg_match(self::PREFIX, $text, $prefix)) {
            $text = '';

            return strtoupper($prefix[1]);
        }
        preg_match_all(self::SKU, $text, $matches, PREG_SET_ORDER);
        $codes = [];
        foreach ($matches as $match) {
            $candidate = rtrim($match[1] ?: $match[2], '.');
            if (! $match[1] && (! preg_match('/[a-z]/', $candidate) || preg_match('/^\d|^(?:giant|trek|specialized|cannondale|giro|lezyne|camelbak)-/', $candidate))) {
                continue;
            }
            $codes[] = strtoupper($candidate);
            $text = str_replace($match[0], ' ', $text);
        }
        if (count($codes) > 1 || ! $codes && preg_match('/\bsku\b/', $text)) {
            throw new InvalidArgumentException('Bạn nhập một mã SKU đầy đủ để mình kiểm tra nhé.');
        }

        return $codes[0] ?? null;
    }

    private function dimensions(string &$text, array &$filters): void
    {
        $text = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:km|kg)\b/', ' ', $text);
        if (RiderSize::mentionsMeasurement($text)) {
            $height = RiderSize::extractHeight($text);
            if (! $height || preg_match('/\b(?:vong dau|yen|chieu dai|chieu rong|chan trong|khung(?: xe)? cao|cao khung|sai tay)\b/', $text)) {
                throw new InvalidArgumentException('Bạn cho một chiều cao người lái rõ đơn vị, ví dụ 1m70 hoặc 170 cm.');
            }
            $filters['chieu_cao_cm'] = $height;
        }
        $text = preg_replace('~\bm\s*/\s*l\b~', 'ml', $text);
        $pattern = '~\b(?:banh(?: xe)?\s*|vanh\s*|(?=700c\b|\d+(?:[.,]\d+)?\s*inch\b))(\d+(?:[.,]\d+)?c?)\s*(?:inch)?\b~';
        if (preg_match_all($pattern, $text, $wheels) > 1) {
            throw new InvalidArgumentException('Bạn muốn cỡ bánh nào?');
        }
        if ($wheels[1]) {
            $wheel = strtoupper(str_replace(',', '.', $wheels[1][0]));
            if (! in_array($wheel, ['26', '27.5', '29', '700C'], true)) {
                throw new InvalidArgumentException('Bạn cho biết cỡ bánh, ví dụ 27.5, 29 hoặc 700C.');
            }
            $filters['kich_thuoc_banh'] = $wheel;
            $text = str_replace($wheels[0][0], ' ', $text);
        }
        if (preg_match_all('~\b(?:khung(?: size)?|size|co(?: khung)?)\s+(xxs|xs|s|ml|m|l|xl|xxl|[3-7]\d(?![.,]\d|\s*(?:tr|cu|nghin|ngan|k|dong|d\b|vnd|₫|den \d|[-–])))\b~u', $text, $sizes) > 1
            || preg_match('/\b(?:xxs|xs|s|ml|m|l|xl|xxl)\s*(?:,|hay|hoac|va|\/)\s*(?:xxs|xs|s|ml|m|l|xl|xxl)\b/', $text)) {
            throw new InvalidArgumentException('Bạn muốn lọc theo một cỡ khung nào?');
        }
        if ($sizes[1]) {
            $filters['kich_thuoc_khung'] = $sizes[1][0] === 'ml' ? 'M/L' : strtoupper($sizes[1][0]);
            $text = str_replace($sizes[0][0], ' ', $text);
        }
    }

    private static function matches(string $text, array $dictionary): array
    {
        return array_keys(array_filter($dictionary, static fn ($pattern) => preg_match('~\b(?:'.$pattern.')\b~', $text)));
    }
}
