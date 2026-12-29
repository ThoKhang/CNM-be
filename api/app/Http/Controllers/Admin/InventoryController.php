<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryIndexRequest;
use App\Http\Resources\AdminInventoryResource;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class InventoryController extends Controller
{
    public function index(InventoryIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = ProductVariant::query()->select([
            'ma_bien_the', 'ma_san_pham', 'ma_sku', 'mau_sac', 'kich_thuoc_khung',
            'kich_thuoc_banh', 'so_luong_ton', 'trang_thai_ban',
        ])->with(['cover', 'product:ma_san_pham,ten_san_pham,trang_thai_ban', 'product.cover']);

        $keyword = trim($filters['q'] ?? '');
        if ($keyword !== '') {
            $term = '%'.strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $search) use ($term) {
                $search->whereRaw("LOWER(ma_sku) LIKE LOWER(?) ESCAPE '!'", [$term])
                    ->orWhereHas('product', fn (Builder $product) => $product->whereRaw("ten_san_pham LIKE ? ESCAPE '!'", [$term]));
            });
        }

        $threshold = config('inventory.low_stock_threshold');
        match ($filters['trang_thai_ton'] ?? 'tat_ca') {
            'het_hang' => $query->where('so_luong_ton', 0),
            'sap_het' => $query->whereBetween('so_luong_ton', [1, $threshold]),
            'con_hang' => $query->where('so_luong_ton', '>', $threshold),
            'tat_ca' => null,
        };

        $page = $query->orderBy('ma_bien_the')->paginate($filters['per_page'] ?? 12, page: $filters['page'] ?? 1);

        return response()->json([
            'data' => AdminInventoryResource::collection($page->getCollection()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
