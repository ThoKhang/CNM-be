<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class AdminProductImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $path = $this->getRawOriginal('duong_dan_anh');
        $public = Str::startsWith($path, ['/images/', '/storage/', '/catalog/'])
            || ! Str::startsWith($path, ['/', '\\']) && ! str_contains($path, ':');

        return [
            'ma_hinh_anh' => $this->ma_hinh_anh,
            'ma_san_pham' => $this->ma_san_pham,
            'ma_bien_the' => $this->ma_bien_the,
            'duong_dan_anh' => $public && ! str_contains($path, '..') ? $this->duong_dan_anh : null,
            'la_anh_chinh' => $this->la_anh_chinh,
            'thu_tu_hien_thi' => $this->thu_tu_hien_thi,
        ];
    }
}
