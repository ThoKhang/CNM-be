<?php

namespace App\Http\Resources;

use App\Models\Cart;
use App\Services\Cart\CartTotals;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Cart */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ma_gio_hang' => $this->getKey(),
            'dong' => CartItemResource::collection($this->items),
            'tong_hop' => CartTotals::summarize($this->items),
        ];
    }
}
