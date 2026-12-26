<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Products\AdjustStock;
use App\Actions\Products\CreateProduct;
use App\Filters\ProductFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Product::class);

        $query = Product::query()->with(['category', 'brand']);

        match ($request->validated('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'deleted' => $query->onlyTrashed(),
            default => null,
        };

        return AdminProductResource::collection(
            (new ProductFilter($request->validated()))
                ->apply($query)
                ->paginate($request->integer('per_page', 15))
                ->withQueryString()
        );
    }

    public function show(Product $product): AdminProductResource
    {
        Gate::authorize('view', $product);

        return new AdminProductResource($product->load(['category', 'brand']));
    }

    public function store(ProductRequest $request, CreateProduct $create): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $product = $create->handle($request->validated());

        return (new AdminProductResource($product->load(['category', 'brand'])))
            ->response()->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): AdminProductResource
    {
        Gate::authorize('update', $product);

        $product->update($request->validated());

        return new AdminProductResource($product->load(['category', 'brand']));
    }

    public function destroy(Product $product): Response
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return response()->noContent();
    }

    public function restore(Product $product): AdminProductResource
    {
        Gate::authorize('restore', $product);

        $product->restore();

        return new AdminProductResource($product->load(['category', 'brand']));
    }

    public function adjustStock(AdjustStockRequest $request, Product $product, AdjustStock $adjust): AdminProductResource
    {
        Gate::authorize('adjustStock', $product);

        $product = $adjust->handle($product, $request->integer('delta'));

        return new AdminProductResource($product->load(['category', 'brand']));
    }
}
