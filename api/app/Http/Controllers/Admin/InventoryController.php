<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryHistoryRequest;
use App\Http\Requests\Admin\InventoryIndexRequest;
use App\Http\Requests\Admin\InventoryMovementRequest;
use App\Http\Resources\AdminInventoryMovementResource;
use App\Http\Resources\AdminInventoryResource;
use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Services\Inventory\AdminInventoryService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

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

        return $this->paginated($page, AdminInventoryResource::collection($page->getCollection()));
    }

    public function store(InventoryMovementRequest $request, string $variant, AdminInventoryService $service): JsonResponse
    {
        $movement = $service->record($variant, $request->user(), $request->validated());

        return (new AdminInventoryMovementResource($movement))->response()->setStatusCode(201);
    }

    public function history(InventoryHistoryRequest $request, ProductVariant $variant): JsonResponse
    {
        $filters = $request->validated();
        $query = InventoryMovement::query()->whereBelongsTo($variant, 'variant')
            ->with(['order:ma_don_hang,ma_hien_thi_don_hang,trang_thai_don_hang', 'actor:ma_nguoi_dung,ho_ten,vai_tro']);

        if (isset($filters['loai_bien_dong'])) {
            $query->where('loai_bien_dong', $filters['loai_bien_dong']);
        }
        if (isset($filters['q'])) {
            $keyword = strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereHas('order', fn (Builder $order) => $order->whereRaw("ma_hien_thi_don_hang LIKE ? ESCAPE '!'", ['%'.$keyword.'%']));
        }

        // Cùng ngày kinh doanh với OrderQueries. MySQL và Laravel lưu giờ UTC.
        if (isset($filters['tu_ngay'])) {
            $query->where('ngay_tao', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['tu_ngay'], 'Asia/Ho_Chi_Minh')->utc());
        }
        if (isset($filters['den_ngay'])) {
            $query->where('ngay_tao', '<', CarbonImmutable::createFromFormat('!Y-m-d', $filters['den_ngay'], 'Asia/Ho_Chi_Minh')->addDay()->utc());
        }

        $page = $query->orderByDesc('ngay_tao')->orderByDesc('ma_lich_su_ton_kho')
            ->paginate($filters['per_page'] ?? 12, page: $filters['page'] ?? 1);

        if ($page->isNotEmpty()) {
            $variant->load('product:ma_san_pham,ten_san_pham');
            $page->getCollection()->each->setRelation('variant', $variant);
        }

        return $this->paginated($page, AdminInventoryMovementResource::collection($page->getCollection()));
    }

    private function paginated(LengthAwarePaginator $page, AnonymousResourceCollection $data): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
