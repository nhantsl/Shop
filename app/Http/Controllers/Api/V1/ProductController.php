<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Filters\ProductFilter;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        $products = (new ProductFilter($request->validated()))
            ->apply(Product::query()->active()->with(['category', 'brand']))
            ->paginate($request->integer('per_page', 12))
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(string $slug): ProductResource
    {
        return new ProductResource(
            Product::query()->active()->with(['category', 'brand'])->where('slug', $slug)->firstOrFail()
        );
    }
}
