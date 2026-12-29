<?php

namespace App\Services\Chat;

use App\Services\ProductCatalog;
use InvalidArgumentException;
use Normalizer;

/** Tên tra cứu chỉ lấy từ danh mục công khai. Không dùng chữ do khách gửi làm tên cột hay mẫu LIKE. */
final readonly class CatalogVocabulary
{
    public const ACCESSORIES = ['mu-bao-hiem', 'binh-nuoc', 'den-xe', 'bom-xe'];

    public function __construct(private ProductCatalog $catalog) {}

    public static function fold(string $input): string
    {
        $text = mb_strtolower(Normalizer::normalize($input));
        $text = preg_replace('/\bđen\b/u', 'black', $text);
        $text = preg_replace('/\bđèn\b/u', 'lamp', $text);
        $text = preg_replace('/\bđỏ\b/u', 'red', $text);
        // Đại từ chỉ lại lựa chọn trước, tránh đọc “khung đó” thành màu đỏ.
        $text = preg_replace('/\bđó\b/u', 'ay', $text);
        $text = preg_replace('/\bmẫu\b/u', 'model', $text);
        $text = preg_replace('/\bnhóm\b/u', 'group', $text);
        $text = preg_replace('/\bđúng\b/u', 'exact', $text);
        $text = preg_replace('/\btầm\b/u', 'khoang', $text);
        $text = preg_replace('/\p{Mn}+/u', '', Normalizer::normalize(str_replace('đ', 'd', $text), Normalizer::FORM_D));

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Tách tên trước để số hiệu xe không bị đọc thành giá hoặc cỡ. */
    public function extract(string &$text): array
    {
        $products = $this->catalog->visible()->with([
            'brand:ma_thuong_hieu,ten_thuong_hieu,duong_dan_tinh',
            'category:ma_danh_muc,duong_dan_tinh',
        ])->get(['ma_san_pham', 'ma_thuong_hieu', 'ma_danh_muc', 'ten_san_pham', 'duong_dan_tinh']);
        $names = $brands = $groups = $brandGroups = [];
        foreach ($products as $product) {
            if (! $product->brand) {
                continue;
            }
            $brand = self::fold($product->brand->ten_thuong_hieu);
            $brands[$brand] = $product->brand->duong_dan_tinh;
            $name = self::fold($product->ten_san_pham);
            $slug = $product->duong_dan_tinh;
            $category = $product->category?->duong_dan_tinh;
            if (in_array($category, self::ACCESSORIES, true)) {
                $groups[$slug] = 'phu-kien';
            } elseif (in_array($category, ['do-thi', 'dia-hinh', 'duong-truong', 'gravel'], true)) {
                $groups[$slug] = 'xe-dap';
            }
            $brandGroups[$brands[$brand]][$groups[$slug] ?? ''] = true;
            $short = str_starts_with($name, "$brand ") ? substr($name, strlen($brand) + 1) : $name;
            foreach (array_unique([$name, $slug, $short]) as $alias) {
                if (strlen($alias) >= 3 && preg_match('/[a-z]/', $alias)) {
                    $names[$alias][$slug] = true;
                }
            }
            // Chỉ dùng tên rút gọn nếu xác định duy nhất một mẫu.
            $words = explode(' ', $short);
            while (count($words) > 1) {
                array_pop($words);
                $prefix = implode(' ', $words);
                if (strlen($prefix) >= 3 && ! in_array($prefix, ['di hoc', 'di', 'city', 'trail', 'den'], true)) {
                    $names["$brand $prefix"][$slug] = true;
                    if (count($words) >= 2 && preg_match('/\d/', $prefix)) {
                        $names[$prefix][$slug] = true;
                    }
                }
            }
        }
        // Ưu tiên tên đầy đủ trước tên rút gọn.
        uksort($names, static fn ($a, $b) => strlen($b) <=> strlen($a));
        $models = [];
        foreach ($names as $alias => $slugs) {
            if (! str_contains($text, $alias)) {
                continue;
            }
            $pattern = '~(?<![a-z0-9])'.preg_quote($alias, '~').'(?![a-z0-9+])~';
            if (! preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            if (count($slugs) !== 1) {
                throw new InvalidArgumentException('Có nhiều phiên bản cùng tên. Bạn cho biết đầy đủ tên mẫu và thế hệ xe nhé.');
            }
            // "Giant Escape 4 dưới 20 tr" không được ghép số đời xe vào khoảng giá 4–20 triệu.
            $suffix = substr($text, $match[0][1] + strlen($match[0][0]));
            if (preg_match('~^\s+(?:gen\s+)?\d{1,4}\b(?![.,]\d|\s*(?:cm|inch|trieu|tr|cu|k|nghin|dong|vnd|d|₫)\b)~u', $suffix)) {
                throw new InvalidArgumentException('Bạn kiểm tra lại tên mẫu và đời xe, hoặc ghi rõ đơn vị của con số sau tên mẫu nhé.');
            }
            $models[array_key_first($slugs)] = $match[0][1];
            $text = preg_replace_callback($pattern, static fn ($m) => str_repeat(' ', strlen($m[0])), $text);
        }
        asort($models);
        $found = $preferred = $excluded = [];
        $alternatives = implode('|', array_map(fn ($key) => preg_quote((string) $key, '~'), array_keys($brands)));
        if ($alternatives !== '') {
            $brand = '(?:hang |thuong hieu |xe )?(?:'.$alternatives.')';
            foreach (['loai tru' => ShoppingPreferences::EXCLUDE, 'uu tien' => ShoppingPreferences::PREFER] as $intent => $modifier) {
                $list = '~\b(?:'.$modifier.') '.$brand.'(?:\s*(?:,|/|va|voi|lan|hoac)\s*'.$brand.')+\b~';
                $text = preg_replace_callback($list, static function ($match) use ($alternatives, $intent) {
                    preg_match_all('~\b(?:'.$alternatives.')\b~', $match[0], $items);

                    return implode(' ', array_map(fn ($name) => "$intent $name", $items[0]));
                }, $text);
            }
        }
        foreach ($brands as $brand => $slug) {
            $token = preg_quote($brand, '~');
            $text = preg_replace('~\b(?:'.ShoppingPreferences::EXCLUDE.') (?:hang |thuong hieu |xe )?'.$token.'\b~', ' ', $text, -1, $avoid);
            $text = preg_replace('~\b(?:'.ShoppingPreferences::PREFER.') (?:hang |thuong hieu |xe )?'.$token.'\b~', ' ', $text, -1, $want);
            if ($avoid) {
                $excluded[] = $slug;
            }
            if ($want) {
                $preferred[] = $slug;
            }
            // Không để một tên mẫu sai hoặc đã bị ẩn trở thành yêu cầu lấy cả hãng.
            if (preg_match('~\b'.preg_quote($brand, '~').'\s+([a-z]+)\b~', $text, $after)
                && ! preg_match('/^(?:di|xe|gia|duoi|tren|tu|tam|toi|khong|khoang|co|con|hang|mau|size|khung|banh|chat|nhom|carbon|road|gravel|mtb|dia|do|duong|the|cho|cao|den|black|red|trang|xanh|va|hoac|nao|phu|voi|ngan|loai|de|duoc|nhe|nha|thi|uu|thich|giup|re|tiet)$/', $after[1])) {
                throw new InvalidArgumentException('Bạn cho biết tên đầy đủ của mẫu xe hoặc SKU để mình tra đúng phiên bản.');
            }
            $text = preg_replace('~\b'.preg_quote($brand, '~').'\b~', ' ', $text, -1, $count);
            if ($count) {
                $found[] = $slug;
            }
        }
        if (array_intersect($excluded, [...$preferred, ...$found]) || ($preferred && $found)) {
            throw new InvalidArgumentException('Bạn muốn chọn hay loại hãng nào?');
        }
        if (count($models) > 2 || count($found) > 2 || ($found && $models)) {
            throw new InvalidArgumentException('Bạn chọn tối đa hai mẫu cụ thể hoặc hai hãng để so sánh nhé.');
        }
        if (preg_match('/\b(?:hang|thuong hieu)\s+[a-z]/', $text) && ! $found && ! $models
            && ! preg_match('/\b(?:con hang|het hang|hang nao|hang ngay|hang trong|hang con)\b/', $text)) {
            throw new InvalidArgumentException('Bạn cho mình tên hãng hoặc mã SKU đang hiển thị trên cửa hàng nhé.');
        }

        $types = array_unique(array_intersect_key($groups, $models));
        if (count($types) > 1) {
            throw new InvalidArgumentException('Bạn chọn hai mẫu xe hoặc hai phụ kiện cùng nhóm để so sánh nhé.');
        }
        if (! $models && ($found || $preferred)) {
            $types = array_keys(array_merge(...array_values(array_intersect_key($brandGroups, array_flip([...$found, ...$preferred])))));
        }

        return array_filter([
            'mau_xe' => array_keys($models), 'thuong_hieu' => $found,
            'uu_tien_thuong_hieu' => $preferred, 'loai_tru_thuong_hieu' => $excluded,
            'nhom' => count($types) === 1 ? reset($types) : null,
        ]);
    }
}
