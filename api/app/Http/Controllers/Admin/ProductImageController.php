<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageIndexRequest;
use App\Http\Requests\Admin\ProductImageStoreRequest;
use App\Http\Requests\Admin\ProductImageUpdateRequest;
use App\Http\Resources\AdminProductImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\AdminProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ProductImageController extends Controller
{
    public function index(ProductImageIndexRequest $request, Product $product): JsonResponse
    {
        $params = $request->validated();
        // Product::images() của K06 chỉ có ảnh chung. Quản trị xem cả ảnh riêng của SKU.
        $images = ProductImage::query()->whereBelongsTo($product);

        if (isset($params['ma_bien_the'])) {
            $images->where('ma_bien_the', $params['ma_bien_the']);
        } elseif (($params['pham_vi'] ?? null) === 'chung') {
            $images->whereNull('ma_bien_the');
        } elseif (($params['pham_vi'] ?? null) === 'sku') {
            $images->whereNotNull('ma_bien_the');
        }

        $page = $images->orderByDesc('la_anh_chinh')
            ->orderBy('thu_tu_hien_thi')->orderBy('ma_hinh_anh')
            ->paginate($params['per_page'] ?? 12, page: $params['page'] ?? 1);

        return response()->json([
            'data' => AdminProductImageResource::collection($page->getCollection()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function store(ProductImageStoreRequest $request, Product $product, AdminProductImageService $service): JsonResponse
    {
        $images = $service->upload($product, $request->validated());

        return AdminProductImageResource::collection($images)->response()->setStatusCode(201);
    }

    public function update(
        ProductImageUpdateRequest $request,
        Product $product,
        string $image,
        AdminProductImageService $service
    ): AdminProductImageResource {
        return new AdminProductImageResource($service->update($product, $image, $request->validated()));
    }

    public function destroy(Request $request, Product $product, string $image, AdminProductImageService $service): Response
    {
        if ($request->all()) {
            throw ValidationException::withMessages(['body' => 'Chỉ xác định ảnh cần xóa bằng URL.']);
        }

        $service->delete($product, $image);

        return response()->noContent();
    }

    public function show(Product $product, string $image): AdminProductImageResource
    {
        return new AdminProductImageResource(
            ProductImage::query()->whereBelongsTo($product)->findOrFail($image)
        );
    }
}
