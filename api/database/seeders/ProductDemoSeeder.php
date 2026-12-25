<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'development', 'testing')) {
            throw new RuntimeException('Chỉ seed sản phẩm trên DB phát triển hoặc thử nghiệm.');
        }
        DB::transaction(function () {
            $bikes = $this->category('xe-dap', 'Xe đạp');
            $urban = $this->category('do-thi', 'Đường phố', $bikes);
            $helmets = $this->category('mu-bao-hiem', 'Mũ bảo hiểm', $this->category('phu-kien', 'Phụ kiện'));
            $velo = $this->brand('velo7', 'VELO7');

            $student = $this->product($urban, $velo, 'xe-mau-di-hoc-01', 'Xe mẫu Đi Học 01', 6500000, 'Nhôm', 'Khung gọn và lốp có gai nhỏ cho những đoạn đường đi học thay đổi mặt nền.', 'urban', 11);
            $this->variant($student, 'DH01-DEN-M-275', 'Đen', 'M', '27.5', 6400000, 1, 101);
            $this->variant($student, 'DH01-DEN-L-275', 'Đen', 'L', '27.5', 7200000, 0, 102);
            $this->image($student, 'xe3', 101);

            $city = $this->product($urban, $this->brand('city', 'City'), 'city-s1', 'City S1 Classic', 6490000, 'Thép', 'Khung thấp, tay lái cao và baga sau tiện chở đồ.', 'xe2');
            $this->variant($city, 'CITY-S1-S', 'Xanh nhạt', 'S', '26', 6490000, 4);
            $helmet = $this->product($helmets, $velo, 'mu-v1', 'Mũ bảo hiểm V1', 390000, 'Polycarbonate', 'Dây đai điều chỉnh cho vòng đầu 55–59 cm.', 'hat');
            $this->variant($helmet, 'V1-DEN', 'Đen', 'khong_ap_dung', 'khong_ap_dung', 390000, 12);

            $ridge = $this->product($this->category('dia-hinh', 'Địa hình', $bikes), $this->brand('ridge', 'Ridge'), 'ridge-x3', 'Ridge X3 Trail', 24500000, 'Nhôm', 'Phuộc trước và giảm xóc sau cho đường mòn.', 'xe1');
            $this->variant($ridge, 'RIDGE-X3-M', 'Xanh rêu', 'M', '29', 24500000, 2);
            $aero = $this->product($this->category('duong-truong', 'Đường trường', $bikes), $this->brand('aero', 'Aero'), 'aero-r1', 'Aero R1 Carbon', 32990000, 'Carbon', 'Ghi đông cong và vành cao cho đường trường.', 'xe0');
            $this->variant($aero, 'AERO-R1-54', 'Đỏ', '54', '700C', 32990000, 5);
            $terra = $this->product($this->category('gravel', 'Gravel', $bikes), $this->brand('terra', 'Terra'), 'terra-g2', 'Terra G2 Gravel', 18900000, 'Titan', 'Lốp hông nâu có gai nhỏ cho đường sỏi.', 'terra');
            $this->variant($terra, 'TERRA-G2-L', 'Bạc', 'L', '700C', 18900000, 3);
        });
    }

    private function category(string $slug, string $name, ?string $parent = null): string
    {
        return $this->ensure('danh_muc', 'ma_danh_muc', ['duong_dan_tinh' => $slug,
            'ten_danh_muc' => $name,
            'ma_danh_muc_cha' => $parent,
            'trang_thai_hien_thi' => 1],
            [['duong_dan_tinh'], ['ten_danh_muc', 'ma_danh_muc_cha']]);
    }

    private function brand(string $slug, string $name): string
    {
        return $this->ensure('thuong_hieu', 'ma_thuong_hieu', ['duong_dan_tinh' => $slug,
            'ten_thuong_hieu' => $name,
            'trang_thai_hien_thi' => 1], [['duong_dan_tinh'], ['ten_thuong_hieu']]);
    }

    private function product(string $category, string $brand, string $slug, string $name, int $price, string $material, string $description, string $photo, ?int $id = null): string
    {
        $product = $this->ensure('san_pham', 'ma_san_pham', [
            'ma_danh_muc' => $category,
            'ma_thuong_hieu' => $brand,
            'duong_dan_tinh' => $slug,
            'ten_san_pham' => $name,
            'gia_co_ban' => $price,
            'mo_ta_chi_tiet' => $description,
            'thong_so_ky_thuat' => json_encode(['Chất liệu' => $material], JSON_THROW_ON_ERROR),
            'noi_bat' => (int) ($id === 11),
            'trang_thai_ban' => 1,
        ], [['duong_dan_tinh']], $id);
        $this->image($product, $photo);

        return $product;
    }

    private function variant(string $product, string $sku, string $color, string $frame, string $wheel, int $price, int $stock, ?int $id = null): void
    {
        $this->ensure('bien_the_san_pham', 'ma_bien_the', ['ma_san_pham' => $product,
            'ma_sku' => $sku,
            'mau_sac' => $color,
            'kich_thuoc_khung' => $frame,
            'kich_thuoc_banh' => $wheel,
            'gia_ban' => $price,
            'so_luong_ton' => $stock,
            'trang_thai_ban' => 1], [['ma_sku'], ['ma_san_pham', 'mau_sac', 'kich_thuoc_khung', 'kich_thuoc_banh']], $id);
    }

    private function image(string $product, string $photo, ?int $variant = null): void
    {
        $this->ensure('hinh_anh_san_pham', 'ma_hinh_anh', ['ma_san_pham' => $product,
            'ma_bien_the' => $variant,
            'duong_dan_anh' => "/images/$photo.jpg",
            'la_anh_chinh' => 1,
            'thu_tu_hien_thi' => 1], [['ma_san_pham', 'ma_bien_the', 'la_anh_chinh'], ['ma_san_pham', 'ma_bien_the', 'duong_dan_anh']]);
    }

    // Check all unique identities before inserting. Never reset an existing price or stock.
    private function ensure(string $table, string $pk, array $values, array $keys, ?int $id = null): string
    {
        if ($id !== null) {
            $values[$pk] = $id;
            $keys[] = [$pk];
        }
        $query = DB::table($table);
        foreach ($keys as $columns) {
            $query->orWhere(fn ($q) => $q->where(array_intersect_key($values, array_flip($columns))));
        }
        $matches = $query->lockForUpdate()->get();
        if ($matches->isEmpty()) {
            return (string) DB::table($table)->insertGetId($values);
        }
        $row = $matches->first();
        foreach ($values as $field => $value) {
            $same = $field === 'thong_so_ky_thuat' ? json_decode($row->$field, true) === json_decode($value, true) : ($value === null ? $row->$field === null : (string) $row->$field === (string) $value);
            if (! $same || $matches->count() !== 1) {
                throw new RuntimeException("Xung đột $table ($pk={$row->$pk}, $field). Giữ nguyên dữ liệu. Kiểm tra bản ghi hoặc dùng DB thử trống đã nạp 01 và 02.");
            }
        }

        return (string) $row->$pk;
    }
}
