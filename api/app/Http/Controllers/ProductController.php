<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Services\ProductCatalog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function show(string $slug, ProductCatalog $catalog): ProductResource
    {
        return new ProductResource($catalog->find($slug));
    }

    public function related(string $slug, ProductCatalog $catalog): AnonymousResourceCollection
    {
        return ProductResource::collection($catalog->related($slug));
    }
}
