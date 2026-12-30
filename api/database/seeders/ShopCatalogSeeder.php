<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShopCatalogSeeder extends Seeder
{
    private const BRANDS = [
        'giant' => 'Giant',
        'trek' => 'Trek',
        'specialized' => 'Specialized',
        'cannondale' => 'Cannondale',
        'camelbak' => 'CamelBak',
        'giro' => 'Giro',
        'lezyne' => 'Lezyne',
    ];

    protected const CATEGORIES = [
        'xe-dap' => ['Xe đạp', null],
        'duong-truong' => ['Đường trường', 'xe-dap'],
        'dia-hinh' => ['Địa hình', 'xe-dap'],
        'do-thi' => ['Đường phố', 'xe-dap'],
        'gravel' => ['Gravel', 'xe-dap'],
        'phu-kien' => ['Phụ kiện', null],
        'mu-bao-hiem' => ['Mũ bảo hiểm', 'phu-kien'],
        'binh-nuoc' => ['Bình nước', 'phu-kien'],
        'den-xe' => ['Đèn xe', 'phu-kien'],
        'bom-xe' => ['Bơm xe', 'phu-kien'],
    ];

    public function run(): void
    {
        $this->seedCatalog(require __DIR__.'/data/catalog.php', self::BRANDS, self::CATEGORIES);
    }

    /** @return array<string, int> Mã sản phẩm theo slug trên máy đang nạp. */
    protected function seedCatalog(array $catalog, array $brandNames, array $categoryTree): array
    {
        if (! app()->environment('local', 'development', 'testing')) {
            throw new RuntimeException('Chỉ nạp danh mục mẫu vào môi trường phát triển hoặc kiểm thử.');
        }

        return DB::transaction(function () use ($catalog, $brandNames, $categoryTree): array {
            $brands = $categories = $products = [];
            foreach ($brandNames as $slug => $name) {
                $brands[$slug] = $this->findOrAdd('thuong_hieu', 'ma_thuong_hieu', $slug, [
                    'ten_thuong_hieu' => $name,
                ]);
            }
            foreach ($categoryTree as $slug => [$name, $parent]) {
                $categories[$slug] = $this->findOrAdd('danh_muc', 'ma_danh_muc', $slug, [
                    'ten_danh_muc' => $name,
                    'ma_danh_muc_cha' => $parent === null ? null : $categories[$parent],
                ]);
            }

            // ProductDemoSeeder dùng mã sản phẩm 11 và biến thể 101, 102.
            // Nếu bộ đếm còn thấp, chỉ định khóa đầu tiên rồi để MySQL tự cấp các khóa sau.
            $firstProduct = DB::table('san_pham')->where('ma_san_pham', '>=', 11)->exists() ? [] : ['ma_san_pham' => 12];
            $firstVariant = DB::table('bien_the_san_pham')->where('ma_bien_the', '>=', 102)->exists() ? [] : ['ma_bien_the' => 103];

            foreach ($catalog as $slug => $item) {
                $product = $this->findOrAdd('san_pham', 'ma_san_pham', $slug, [
                    'ten_san_pham' => $item['ten'],
                    'ma_thuong_hieu' => $brands[$item['hang']],
                    'ma_danh_muc' => $categories[$item['nhom']],
                ], [
                    'mo_ta_chi_tiet' => $item['mo_ta'],
                    'thong_so_ky_thuat' => json_encode($item['thong_so'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'gia_co_ban' => $item['gia'],
                    'noi_bat' => $item['noi_bat'],
                ], $firstProduct);
                $products[$slug] = $product;

                foreach ($item['bien_the'] as $variant) {
                    [$sku, $color, $frame, $wheel, $stock] = $variant;
                    $identity = [
                        'ma_san_pham' => $product,
                        'mau_sac' => $color,
                        'kich_thuoc_khung' => $frame,
                        'kich_thuoc_banh' => $wheel,
                    ];

                    $existing = DB::table('bien_the_san_pham')->where('ma_sku', $sku)->lockForUpdate()->first();
                    if ($existing !== null) {
                        $changes = [];
                        if (isset($variant['mau_cu']) && $existing->mau_sac === $variant['mau_cu']) {
                            $identity['mau_sac'] = $variant['mau_cu'];
                            $changes['mau_sac'] = $color;
                        }
                        $this->checkIdentity($existing, $identity, "SKU $sku");

                        if (($variant['ngung_ban'] ?? false) && $existing->trang_thai_ban) {
                            $changes['trang_thai_ban'] = false;
                        }
                        if ($changes !== []) {
                            DB::table('bien_the_san_pham')->where('ma_bien_the', $existing->ma_bien_the)->update($changes);
                        }

                        continue;
                    }

                    $id = DB::table('bien_the_san_pham')->insertGetId($firstVariant + $identity + [
                        'ma_sku' => $sku,
                        'gia_ban' => $variant[5] ?? $item['gia'],
                        'so_luong_ton' => $stock,
                        'trang_thai_ban' => ! ($variant['ngung_ban'] ?? false),
                    ]);
                    $firstVariant = [];

                    if ($stock > 0) {
                        DB::table('lich_su_ton_kho')->insert([
                            'ma_bien_the' => $id,
                            'loai_bien_dong' => 'nhap_hang',
                            'so_luong_thay_doi' => $stock,
                            'so_luong_truoc' => 0,
                            'so_luong_sau' => $stock,
                            'ghi_chu' => 'Nhập kho ban đầu từ danh mục mẫu',
                        ]);
                    }
                }
            }

            return $products;
        });
    }

    // Chỉ đối chiếu định danh. Giữ giá, mô tả, trạng thái và tồn kho đã sửa trên từng máy.
    private function findOrAdd(string $table, string $key, string $slug, array $identity, array $defaults = [], array &$first = []): int
    {
        $values = ['duong_dan_tinh' => $slug] + $identity;
        $row = DB::table($table)->where('duong_dan_tinh', $slug)->lockForUpdate()->first();
        if ($row !== null) {
            $this->checkIdentity($row, $values, "$table/$slug");

            return $row->$key;
        }

        $id = DB::table($table)->insertGetId($first + $values + $defaults);
        $first = [];

        return $id;
    }

    private function checkIdentity(object $row, array $values, string $label): void
    {
        foreach ($values as $column => $value) {
            if ($value !== $row->$column) {
                throw new RuntimeException("$label đã tồn tại nhưng khác $column. Hủy đợt nạp.");
            }
        }
    }
}
