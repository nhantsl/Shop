<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function filters(): JsonResponse
    {
        $withActiveCount = ['products' => fn (Builder $q) => $q->active()];

        return response()->json([
            'categories' => CategoryResource::collection(Category::withCount($withActiveCount)->orderBy('name')->get()),
            'brands' => BrandResource::collection(Brand::withCount($withActiveCount)->orderBy('name')->get()),
        ]);
    }
}
