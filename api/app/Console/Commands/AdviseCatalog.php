<?php

namespace App\Console\Commands;

use App\Services\Chat\CatalogAdvisor;
use Illuminate\Console\Command;
use InvalidArgumentException;

class AdviseCatalog extends Command
{
    protected $signature = 'chat:advise {question : Nhu cầu, tên mẫu hoặc SKU} {--preview : Thử với bảng cỡ nháp} {--json}';

    protected $description = 'Kiểm tra tư vấn trên danh mục hiện tại, không ghi phiên hoặc gửi dữ liệu ra ngoài';

    public function handle(CatalogAdvisor $advisor): int
    {
        $preview = (bool) $this->option('preview');
        try {
            $result = $advisor->advise($this->argument('question'), preview: $preview);
        } catch (InvalidArgumentException $error) {
            $this->error($error->getMessage());

            return self::INVALID;
        }
        $encode = static fn ($value) => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($this->option('json')) {
            $this->line($encode(['xem_truoc' => $preview] + $result));

            return self::SUCCESS;
        }
        if ($preview) {
            $this->warn('Xem trước nội bộ, có thể dùng bảng cỡ chưa duyệt.');
        }
        $this->info($result['che_do'].' · '.$result['noi_dung']);
        $this->line($encode((object) $result['bo_loc']));
        foreach ($result['san_pham'] as $item) {
            $this->line(implode(' · ', array_filter([
                $item['ten_san_pham'], $item['ma_sku'], number_format($item['gia_ban'], 0, ',', '.').' ₫',
                $item['mau_sac'], $item['kich_thuoc_khung'], $item['kich_thuoc_banh'],
                $item['con_hang'] ? 'Còn hàng' : 'Hết hàng', $item['ma_bang_co'] ?? null,
                $item['minh_hoa'] ? 'Mẫu minh họa' : null,
                $item['co_3d'] ? 'Có 3D' : null,
            ])));
            $ranking = $item['xep_hang'] ?? null;
            if ($ranking && $ranking['diem_toi_da']) {
                $this->line('  '.$ranking['diem'].'/'.$ranking['diem_toi_da'].' điểm · '.implode(' · ', $ranking['ly_do']));
                if ($ranking['uu_tien_chua_dat']) {
                    $this->line('  Chưa đạt · '.implode(', ', $ranking['uu_tien_chua_dat']));
                }
            }
        }

        return self::SUCCESS;
    }
}
