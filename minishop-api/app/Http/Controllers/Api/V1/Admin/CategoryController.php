<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\Taxonomies\CreateTaxonomy;
use App\Actions\Taxonomies\DeleteTaxonomy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Category::class);

        return CategoryResource::collection(Category::withCount('products')->orderBy('name')->get());
    }

    public function show(Category $category): CategoryResource
    {
        Gate::authorize('view', $category);

        return new CategoryResource($category->loadCount('products'));
    }

    public function store(CategoryRequest $request, CreateTaxonomy $create): JsonResponse
    {
        Gate::authorize('create', Category::class);

        return (new CategoryResource($create->handle(Category::class, $request->validated('name'))))
            ->response()->setStatusCode(201);
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        Gate::authorize('update', $category);

        $category->update($request->validated());   // chỉ đổi name, slug giữ nguyên

        return new CategoryResource($category->loadCount('products'));
    }

    public function destroy(Category $category, DeleteTaxonomy $delete): Response
    {
        Gate::authorize('delete', $category);

        $delete->handle($category);

        return response()->noContent();
    }
}
