<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Resources\AdminProductResource;
use App\Services\AdminProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function __construct(private readonly AdminProductService $products) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $page = $this->products->listing($request->validated());

        return response()->json([
            'data' => AdminProductResource::collection($page->items()),
            'meta' => [
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function show(string $id): AdminProductResource
    {
        return new AdminProductResource($this->products->find($id));
    }

    public function store(SaveProductRequest $request): JsonResponse
    {
        $product = $this->products->save($request->validated());

        return (new AdminProductResource($product))->response()->setStatusCode(201);
    }

    public function update(SaveProductRequest $request, string $id): AdminProductResource
    {
        return new AdminProductResource($this->products->save($request->validated(), $id));
    }

    public function destroy(string $id): Response
    {
        $this->products->delete($id);

        return response()->noContent();
    }
}
