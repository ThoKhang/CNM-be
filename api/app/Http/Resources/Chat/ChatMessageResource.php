<?php

namespace App\Http\Resources\Chat;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ChatMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ma_tin_nhan' => (string) $this->getKey(),
            'ma_phien_chat' => (string) $this->ma_phien_chat,
            'ma_yeu_cau' => $this->ma_yeu_cau,
            'nguoi_gui' => $this->nguoi_gui,
            'noi_dung' => $this->noi_dung,
            'trang_thai' => $this->trang_thai,
            'thoi_gian_gui' => $this->thoi_gian_gui->toISOString(),
        ] + ($this->resource->tuVan ?? []);
    }
}
