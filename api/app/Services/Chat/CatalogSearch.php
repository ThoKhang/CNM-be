<?php

namespace App\Services\Chat;

use App\Models\NguonTriThuc;
use App\Models\ProductVariant;
use App\Services\ProductCatalog;
use App\Services\Rag\KnowledgeFile;
use App\Services\Rag\KnowledgeReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class CatalogSearch
{
    public function __construct(private ProductCatalog $catalog, private KnowledgeReader $reader) {}

    /** Dùng lại hợp đồng danh mục, mọi điều kiện bán nằm trên cùng một bản ghi biến thể. */
    private function candidates(array $filters): Builder
    {
        $exact = isset($filters['ma_sku']);
        $group = $filters['danh_muc'] ?? $filters['nhom'] ?? null;
        if (! $group && ! $exact && ! isset($filters['mau_xe']) && ! isset($filters['thuong_hieu'])) {
            $group = 'xe-dap';
        }
        $query = $this->catalog->candidateVariants([
            'danh_muc' => $group ? [$group] : [],
            'thuong_hieu' => $filters['thuong_hieu'] ?? [],
            'mau' => isset($filters['mau_sac']) ? [$filters['mau_sac']] : [],
            'khung' => match ($filters['kich_thuoc_khung'] ?? null) {
                null => [], 'M/L' => ['M/L', 'ML'], default => [$filters['kich_thuoc_khung']],
            },
            'banh' => isset($filters['kich_thuoc_banh']) ? [$filters['kich_thuoc_banh']] : [],
            'gia_tu' => $filters['gia_tu'] ?? null, 'gia_den' => $filters['gia_den'] ?? null,
            'con_hang' => ! $exact,
        ]);
        if ($exact) {
            return $query->where('ma_sku', $filters['ma_sku']);
        }
        if (isset($filters['loai_tru_mau_sac'])) {
            $query->whereNotIn('mau_sac', $filters['loai_tru_mau_sac']);
        }
        if (isset($filters['loai_tru_thuong_hieu'])) {
            $query->whereHas('product.brand', fn (Builder $brand) => $brand->whereNotIn('duong_dan_tinh', $filters['loai_tru_thuong_hieu']));
        }
        if ($filters['co_3d'] ?? false) {
            $query->whereExists(self::visibleModel());
        }
        if (isset($filters['gia_tu']) && ! $filters['gom_gia_tu']) {
            $query->where('gia_ban', '>', $filters['gia_tu']);
        }
        if (isset($filters['gia_den']) && ! $filters['gom_gia_den']) {
            $query->where('gia_ban', '<', $filters['gia_den']);
        }
        if (! array_intersect_key($filters, array_flip(['mau_xe', 'muc_dich', 'chat_lieu', 'vi_tri', 'loai_bom', 'loai_tru_chat_lieu']))) {
            return $query;
        }

        return $query->whereHas('product', function (Builder $product) use ($filters) {
            if (isset($filters['mau_xe'])) {
                $product->whereIn('duong_dan_tinh', $filters['mau_xe']);
            }
            foreach (['chat_lieu' => 'Chất liệu', 'vi_tri' => 'Vị trí', 'loai_bom' => 'Loại bơm'] as $key => $field) {
                if (isset($filters[$key])) {
                    $product->where("thong_so_ky_thuat->$field", 'like', $filters[$key].'%');
                }
            }
            foreach ($filters['loai_tru_chat_lieu'] ?? [] as $material) {
                $product->where('thong_so_ky_thuat->Chất liệu', 'not like', $material.'%');
            }
            $purposes = $filters['muc_dich'] ?? [];
            foreach ($purposes as $purpose) {
                $groups = CatalogPurpose::groups($purpose, $purposes);
                $product->where(function (Builder $match) use ($purpose, $groups) {
                    $match->whereJsonContains('thong_so_ky_thuat->muc_dich', $purpose)
                        ->orWhere(fn (Builder $fallback) => $fallback->whereNull('thong_so_ky_thuat->muc_dich')
                            ->whereHas('category', fn (Builder $category) => $category->whereIn('duong_dan_tinh', $groups)));
                });
            }
        });
    }

    public function search(array $filters, bool $preview = false, array $excludeProducts = [], ?array $onlyVariants = null, array $previous = []): array
    {
        if ($preview && ! app()->runningInConsole()) {
            throw new InvalidArgumentException('Chỉ xem trước bằng Artisan.');
        }

        $height = $filters['chieu_cao_cm'] ?? null;
        $compare = $onlyVariants === null && count($filters['mau_xe'] ?? []) === 2;
        $query = $this->candidates($filters);
        if ($onlyVariants !== null) {
            // Chỉ xếp lại các SKU đã xuất hiện trong danh sách đang xem.
            $query->whereKey($onlyVariants);
        }
        if ($excludeProducts) {
            $query->whereNotIn('ma_san_pham', $excludeProducts);
        }
        $picked = $charts = [];
        $missing = false;
        $cheapestAccessory = ! $compare && ShoppingFilters::group($filters) === 'phu-kien' && isset($filters['gia_re_nhat']);
        $limit = $compare ? 2 : ($cheapestAccessory ? 1 : 3);
        // Một truy vấn loại các mẫu chưa có bảng cỡ công khai. Vẫn xác minh lại từng bảng khi dùng.
        if ($height !== null) {
            $available = NguonTriThuc::readable($preview)->where('loai', 'bang_co')
                ->whereNotNull('ma_san_pham')->select('ma_san_pham');
            $missing = (clone $query)->whereNotIn('ma_san_pham', clone $available)->exists();
            $query->whereIn('ma_san_pham', $available);
        }
        // Duyệt hết ứng viên theo lô. Chỉ giữ tối đa ba mẫu đã qua kiểm cỡ.
        $ordered = self::rankable(clone $query, $filters);
        $towardLimit = isset($filters['gia_mong_muon']) && empty($filters['gia_re_nhat']);
        $ordered->orderBy('gia_ban', $towardLimit ? 'desc' : 'asc')->orderBy('ma_bien_the');
        foreach ($ordered->lazy(150) as $variant) {
            $id = $variant->ma_san_pham;
            if (! $variant->product || ! CatalogPurpose::matches($variant->product->thong_so_ky_thuat, $filters['muc_dich'] ?? [])) {
                continue;
            }
            // Đây là điểm tối đa nếu khung hợp lệ. Bỏ qua lần đọc bảng cỡ
            // nếu ngay cả khi hợp lệ, SKU vẫn không thể cải thiện kết quả.
            $score = CatalogRanking::score($variant, $filters);
            $key = CatalogRanking::key($variant, $score, $filters);
            if ((isset($picked[$id]) && $key >= $picked[$id]['key'])
                || (count($picked) === $limit && $key >= end($picked)['key'])) {
                continue;
            }
            if ($height !== null) {
                if (! array_key_exists($id, $charts)) {
                    $charts[$id] = $this->reader->sizeRanges($id, $height, $preview);
                }
                $chart = $charts[$id];
                if (! $chart || ! self::hasFrame($chart['nguon']['du_lieu_co']['khoang'], $variant->kich_thuoc_khung)) {
                    $missing = true;

                    continue;
                }
                if (! self::hasFrame($chart['khoang_phu_hop'], $variant->kich_thuoc_khung)) {
                    continue;
                }
            }
            $picked[$id] = ['sku' => $variant->getKey(), 'key' => $key];
            uasort($picked, fn ($a, $b) => $a['key'] <=> $b['key']);
            if (count($picked) > $limit) {
                array_pop($picked);
            }
        }

        $cards = $sources = [];
        if ($picked) {
            $showroom = (new KnowledgeFile(resource_path('showroom.json'), list: false))->read();
            // Đọc lại trên kết nối ghi, giữ toàn bộ bộ lọc và chỉ lấy các SKU đã chọn.
            $live = self::withModelStatus(self::rankable(clone $query, $filters))
                ->whereKey(array_column($picked, 'sku'))->sharedLock()->get()->keyBy('ma_bien_the');
            foreach ($picked as $productId => $selection) {
                $sku = $live->get($selection['sku']);
                if (! $sku?->product || (string) $productId !== (string) $sku->ma_san_pham
                    || ! CatalogPurpose::matches($sku->product->thong_so_ky_thuat, $filters['muc_dich'] ?? [])) {
                    continue;
                }
                $card = $this->card($sku, $showroom);
                if (! isset($filters['ma_sku'])) {
                    $score = CatalogRanking::score($sku, $filters);
                    if (CatalogRanking::key($sku, $score, $filters) !== $selection['key']) {
                        continue;
                    }
                    $card['xep_hang'] = $score;
                }
                if ($height !== null) {
                    $chart = $charts[$productId];
                    $ref = $chart['nguon'];
                    if (! self::hasFrame($chart['khoang_phu_hop'], $sku->kich_thuoc_khung)
                        || (! $preview && ! $this->reader->resolve($ref['ma_nguon'], $ref['phien_ban'], $ref['ma_doan']))) {
                        $missing = true;

                        continue;
                    }
                    $card['khung_tham_khao'] = array_column($chart['khoang_phu_hop'], 'khung');
                    $card['ma_bang_co'] = $ref['ma_nguon'];
                    $sources[] = array_intersect_key($ref, array_flip(['ma_nguon', 'phien_ban', 'ma_doan', 'ma_san_pham', 'tieu_de', 'duong_dan']));
                }
                $cards[] = $card;
            }
        }

        if ($compare && count($cards) < 2) {
            return self::response($missing ? 'thieu_nguon' : 'khong_khop', 'Chưa đủ hai mẫu thỏa điều kiện để so sánh. Bạn muốn kiểm tra lại màu, cỡ hoặc ngân sách nào?');
        }
        if (! $cards) {
            if ($missing) {
                return self::response('thieu_nguon', 'Mình chưa xác nhận được cỡ khung theo chiều cao của bạn. Một số xe còn thiếu bảng cỡ cho đúng phiên bản. Bạn có thể thử xe trực tiếp hoặc cho mình tên mẫu khác để kiểm tra.');
            }
            if (isset($filters['ma_sku'])) {
                return $this->byPrefix($filters['ma_sku'], $excludeProducts);
            }

            $message = 'Mình chưa tìm thấy xe hoặc phụ kiện còn hàng đáp ứng tất cả yêu cầu.';
            if (ShoppingFilters::group($filters) === 'phu-kien') {
                $message = 'Mình chưa tìm thấy '.ShoppingSummary::subject($filters).' còn hàng phù hợp với các tiêu chí này.';
                if (isset($filters['mau_sac'])) {
                    return self::response('khong_khop', $message.' Bạn đang lọc màu '.mb_strtolower($filters['mau_sac']).'. Bạn có thể nhắn “bỏ màu” để xem các màu khác.');
                }
            }
            if (isset($filters['gia_den']) && ShoppingFilters::group($filters) === 'xe-dap') {
                $budget = ($filters['gom_gia_den'] ? 'tối đa ' : 'dưới ').number_format($filters['gia_den'], 0, ',', '.').' ₫';
                $message = "Mình chưa tìm thấy xe còn hàng đáp ứng đủ yêu cầu với ngân sách $budget.";
            }

            $next = ! $excludeProducts && ShoppingFilters::group($filters) === 'xe-dap'
                ? BikeAdvice::alternative($filters) : 'Bạn muốn thay đổi tiêu chí nào?';

            return self::response('khong_khop', $message.' '.$next);
        }
        if (isset($filters['ma_sku'])) {
            $item = $cards[0];
            $price = number_format($item['gia_ban'], 0, ',', '.');
            $stock = $item['con_hang'] ? 'còn hàng' : 'đã hết hàng';

            return self::response('sku', "{$item['ten_san_pham']} (mã {$item['ma_sku']}) hiện $stock, giá $price ₫.", $cards);
        }

        if ($compare) {
            $bySlug = array_column($cards, null, 'duong_dan_tinh');
            $cards = array_map(fn ($slug) => $bySlug[$slug], $filters['mau_xe']);
            $difference = $cards[0]['gia_ban'] - $cards[1]['gia_ban'];
            $message = $difference
                ? $cards[$difference < 0 ? 0 : 1]['ten_san_pham'].' rẻ hơn '.$cards[$difference < 0 ? 1 : 0]['ten_san_pham'].' '.ShoppingSummary::price(abs($difference)).'.'
                : 'Hai cấu hình có cùng giá.';
        } elseif (ShoppingFilters::group($filters) === 'xe-dap') {
            $message = BikeAdvice::listing($cards, $filters, $previous);
        } else {
            $budget = ShoppingSummary::budget($filters);
            $subject = ShoppingSummary::subject($filters);
            $scope = $budget ? " $budget" : '';
            if ($cheapestAccessory) {
                $name = $cards[0]['ten_san_pham'];
                $price = ShoppingSummary::price($cards[0]['gia_ban']);
                $message = "$name là mẫu $subject$scope rẻ nhất còn hàng theo tiêu chí của bạn. Giá hiện tại là $price.";
            } else {
                $message = 'Mình tìm được '.count($cards)." mẫu $subject$scope còn hàng.";
            }
        }
        $bike = ! $compare && ShoppingFilters::group($filters) === 'xe-dap';
        if (! $bike && array_any($cards, fn ($card) => $card['xep_hang']['uu_tien_chua_dat'] !== [])) {
            $message .= ' Một số lựa chọn chưa đáp ứng hết sở thích của bạn.';
        }
        $purposes = $filters['muc_dich'] ?? [];
        $askedRoute = false;
        if (in_array('di_tour', $purposes, true) && array_intersect($purposes, ['di_hoc', 'di_lam'])) {
            if (array_any($cards, fn ($card) => $card['xep_hang']['can_cu_muc_dich'] === 'danh_muc')) {
                $message .= ' Mẫu chỉ gợi ý theo danh mục vẫn cần xác nhận có đáp ứng cả hai nhu cầu.';
            }
            if (! isset($filters['quang_duong_km']) && ! array_intersect($filters['boi_canh_di_xe'] ?? [], ['nhua', 'go_ghe'])) {
                $askedRoute = true;
                $message .= ' Với nhu cầu đi lại và đi phượt, bạn cho biết thêm mặt đường và quãng đường để kiểm tra kỹ hơn nhé.';
            }
        }
        if ($height !== null) {
            $message .= ' ';
            $message .= array_any($cards, fn ($c) => count($c['khung_tham_khao']) > 1)
                ? 'Có mẫu nằm giữa hai cỡ. Hãy thử cả hai trước khi chọn. Cỡ tham khảo khác có thể chưa có sẵn.'
                : 'Cỡ khung chỉ để tham khảo. Bạn nên thử xe trước khi chọn.';
        }
        if (array_any($cards, fn ($card) => $card['minh_hoa'])) {
            $message .= count($cards) === 1 ? ' Đây là xe minh họa.' : ' Lưu ý các mẫu có nhãn “Minh họa” chỉ để tham khảo.';
        }
        if ($bike && ! $askedRoute) {
            $question = BikeAdvice::question($filters);
            if ($question && (! $previous || $question !== BikeAdvice::question($previous))) {
                $message .= "\n\n".$question;
            }
        }

        return self::response($compare ? 'so_sanh' : 'tu_van', $message, $cards, $sources);
    }

    /** Tra mã rút gọn sau khi đã thử mã chính xác. Không gộp hai cỡ của cùng một mẫu. */
    private function byPrefix(string $prefix, array $excludeProducts): array
    {
        $miss = self::response('khong_khop', 'Mình chưa tìm thấy mã này. Bạn kiểm tra lại hoặc gửi vài ký tự đầu của mã SKU nhé.');
        if (strlen(rtrim($prefix, '-')) < 3) {
            return $miss;
        }

        $pattern = strtr($prefix, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $variants = self::withModelStatus($this->catalog->candidateVariants([]))
            ->whereNotIn('ma_san_pham', $excludeProducts)
            ->whereRaw("ma_sku LIKE ? ESCAPE '!'", [$pattern])
            ->with('product:ma_san_pham,ten_san_pham,duong_dan_tinh')
            ->orderByRaw('so_luong_ton > 0 DESC')->orderBy('ma_sku')
            ->limit(4)->sharedLock()->get();
        if ($variants->isEmpty()) {
            return $miss;
        }

        $showroom = (new KnowledgeFile(resource_path('showroom.json'), list: false))->read();
        $cards = $variants->take(3)->map(fn ($variant) => $this->card($variant, $showroom))->all();
        $count = count($cards);
        $lead = $variants->count() > $count ? 'Mình gửi bạn 3 trong số các mã' : "Mình tìm thấy $count mã";
        $question = $count === 1 ? 'Đây có phải mẫu bạn đang tìm không?' : 'Bạn muốn xem mã nào? Bạn có thể chọn theo số thứ tự bên dưới.';

        return self::response('sku', "$lead bắt đầu bằng “{$prefix}”. $question", $cards);
    }

    private static function hasFrame(array $ranges, ?string $frame): bool
    {
        // SourceLibrary chỉ chấp nhận nhãn thực của SKU. Không xóa dấu "/" ở cỡ số.
        return array_any($ranges, fn ($range) => $range['khung'] === $frame);
    }

    private static function rankable(Builder $query, array $filters): Builder
    {
        $query->with('product:ma_san_pham,ten_san_pham,duong_dan_tinh,thong_so_ky_thuat,ma_thuong_hieu');
        if (isset($filters['uu_tien_thuong_hieu'])) {
            $query->with('product.brand:ma_thuong_hieu,duong_dan_tinh');
        }
        if (isset($filters['uu_tien_3d'])) {
            $query->select('bien_the_san_pham.*')->selectSub(self::visibleModel()->limit(1), 'co_3d');
        }

        return $query;
    }

    private static function visibleModel(): Query
    {
        return DB::table('mo_hinh_3d_san_pham as glb')->selectRaw('1')
            ->whereColumn('glb.ma_san_pham', 'bien_the_san_pham.ma_san_pham')
            ->where('glb.trang_thai_hien_thi', true)
            ->where(fn ($scope) => $scope->whereNull('glb.ma_bien_the')
                ->orWhereColumn('glb.ma_bien_the', 'bien_the_san_pham.ma_bien_the'));
    }

    private static function withModelStatus(Builder $query): Builder
    {
        return $query->select('bien_the_san_pham.*')->selectSub(self::visibleModel()->limit(1), 'co_3d')
            ->selectSub(DB::table('mo_hinh_3d_san_pham as demo')->selectRaw('1')
                ->whereColumn('demo.ma_san_pham', 'bien_the_san_pham.ma_san_pham')
                ->where('demo.duong_dan_glb', 'like', 'models/showroom/%')->limit(1), 'xe_demo');
    }

    /** Nạp một lần cho cả trang lịch sử, kể cả SKU vừa hết hàng. */
    public function currentCards(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $showroom = (new KnowledgeFile(resource_path('showroom.json'), list: false))->read();

        return self::withModelStatus($this->catalog->candidateVariants([]))->whereKey($ids)
            ->with('product:ma_san_pham,ten_san_pham,duong_dan_tinh')->get()
            ->filter(fn ($sku) => $sku->product !== null)
            ->mapWithKeys(fn ($sku) => [$sku->getKey() => $this->card($sku, $showroom)])->all();
    }

    private function card(ProductVariant $sku, array $showroom): array
    {
        $slug = $sku->product->duong_dan_tinh;

        return [
            'ma_san_pham' => (string) $sku->ma_san_pham, 'ma_bien_the' => (string) $sku->getKey(),
            'ma_sku' => $sku->ma_sku, 'ten_san_pham' => $sku->product->ten_san_pham,
            'duong_dan_tinh' => $slug, 'duong_dan' => '/san-pham/'.rawurlencode($slug),
            'gia_ban' => $sku->gia_ban, 'con_hang' => $sku->so_luong_ton > 0,
            'mau_sac' => $sku->mau_sac, 'kich_thuoc_khung' => $sku->kich_thuoc_khung,
            'kich_thuoc_banh' => $sku->kich_thuoc_banh, 'minh_hoa' => isset($showroom[$slug]) || (bool) $sku->xe_demo,
            'co_3d' => (bool) $sku->co_3d,
        ];
    }

    public static function response(string $mode, string $message, array $cards = [], array $sources = []): array
    {
        return [
            'che_do' => $mode, 'noi_dung' => $message, 'kiem_tra_luc' => now('UTC')->toISOString(),
            'san_pham' => $cards, 'nguon' => $sources,
        ];
    }
}
