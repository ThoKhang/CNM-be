<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductListRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductCatalog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(ProductListRequest $request, ProductCatalog $catalog): AnonymousResourceCollection
    {
        $page = $catalog->listing($request->validated());

        return ProductResource::collection($page->getCollection())->additional(['meta' => [
            'page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'last_page' => $page->lastPage(),
            'bo_loc' => $catalog->filterOptions($request->validated('danh_muc', [])),
        ]]);
    }

    public function show(string $slug, ProductCatalog $catalog): ProductResource
    {
        return new ProductResource($catalog->find($slug));
    }

    public function related(string $slug, ProductCatalog $catalog): AnonymousResourceCollection
    {
        return ProductResource::collection($catalog->related($slug));
    }
}
