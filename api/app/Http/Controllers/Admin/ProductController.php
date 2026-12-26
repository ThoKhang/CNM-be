<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\ProductWriteRequest;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use App\Services\AdminProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function __construct(private readonly AdminProductService $products) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $page = $this->products->paginate($request->validated());

        return response()->json([
            'data' => AdminProductResource::collection($page->getCollection()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function show(Product $product): AdminProductResource
    {
        return new AdminProductResource($this->products->details($product));
    }

    public function store(ProductWriteRequest $request): JsonResponse
    {
        return $this->save(new Product, $request)->response()->setStatusCode(201);
    }

    public function update(ProductWriteRequest $request, Product $product): AdminProductResource
    {
        return $this->save($product, $request);
    }

    private function save(Product $product, ProductWriteRequest $request): AdminProductResource
    {
        return new AdminProductResource($this->products->save($product, $request->validated()));
    }

    public function destroy(Product $product): Response
    {
        $this->products->delete($product);

        return response()->noContent();
    }
}
