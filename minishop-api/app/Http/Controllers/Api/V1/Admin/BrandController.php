<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Taxonomies\CreateTaxonomy;
use App\Actions\Taxonomies\DeleteTaxonomy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BrandController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Brand::class);

        return BrandResource::collection(Brand::withCount('products')->orderBy('name')->get());
    }

    public function show(Brand $Brand): BrandResource
    {
        Gate::authorize('view', $Brand);

        return new BrandResource($Brand->loadCount('products'));
    }

    public function store(BrandRequest $request, CreateTaxonomy $create): JsonResponse
    {
        Gate::authorize('create', Brand::class);

        return (new BrandResource($create->handle(Brand::class, $request->validated('name'))))
            ->response()->setStatusCode(201);
    }

    public function update(BrandRequest $request, Brand $Brand): BrandResource
    {
        Gate::authorize('update', $Brand);

        $Brand->update($request->validated());   // chỉ đổi name, slug giữ nguyên

        return new BrandResource($Brand->loadCount('products'));
    }

    public function destroy(Brand $Brand, DeleteTaxonomy $delete): Response
    {
        Gate::authorize('delete', $Brand);

        $delete->handle($Brand);

        return response()->noContent();
    }
}
