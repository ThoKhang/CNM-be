<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $advice = $this->resource->tuVan;
        if ($advice !== null) {
            // Dựa trên bằng chứng còn hiển thị sau khi kiểm tra lại nguồn, kể cả khi tải lịch sử.
            $cards = ! empty($advice['san_pham']) || ! empty($advice['mau_tham_khao']);
            $sources = ! empty($advice['nguon']);
            $advice['kenh_tra_loi'] = match (true) {
                $sources && $cards => 'mysql_rag',
                $sources && ($this->resource->thong_tin_tu_van['sinh_boi_gemini'] ?? false) => 'gemini',
                $sources => 'rag',
                $cards => 'mysql',
                default => 'noi_bo',
            };
        }

        return [
            'ma_tin_nhan' => (string) $this->getKey(),
            'ma_phien_chat' => (string) $this->ma_phien_chat,
            'ma_yeu_cau' => $this->ma_yeu_cau,
            'nguoi_gui' => $this->nguoi_gui,
            'noi_dung' => $this->noi_dung,
            'trang_thai' => $this->trang_thai,
            'thoi_gian_gui' => $this->thoi_gian_gui->toISOString(),
        ] + ($advice ?? []);
    }
}
