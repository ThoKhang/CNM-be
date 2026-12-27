<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductVariantWriteRequest;
use App\Http\Resources\AdminProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\AdminProductVariantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductVariantController extends Controller
{
    public function __construct(private readonly AdminProductVariantService $variants) {}

    public function index(Request $request, Product $product): JsonResponse
    {
        $params = $request->validate([
            'page' => ['integer', 'between:1,2147483647'],
            'per_page' => ['integer', 'between:1,50'],
        ], [
            'integer' => 'Tham số phân trang phải là số nguyên.',
            'between' => 'Tham số phân trang phải từ :min đến :max.',
        ]);
        $page = $product->variants()->orderBy('ma_bien_the')
            ->paginate($params['per_page'] ?? 12, page: $params['page'] ?? 1);

        return response()->json([
            'data' => AdminProductVariantResource::collection($page->getCollection()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function show(Product $product, ProductVariant $variant): AdminProductVariantResource
    {
        return new AdminProductVariantResource($variant);
    }

    public function store(ProductVariantWriteRequest $request, Product $product): JsonResponse
    {
        $variant = $this->variants->save($product, $request->validated());

        return (new AdminProductVariantResource($variant))->response()->setStatusCode(201);
    }

    public function update(ProductVariantWriteRequest $request, Product $product, ProductVariant $variant): AdminProductVariantResource
    {
        return new AdminProductVariantResource($this->variants->save($product, $request->validated(), $variant));
    }

    public function destroy(Product $product, ProductVariant $variant): Response
    {
        $this->variants->delete($product, $variant);

        return response()->noContent();
    }
}
