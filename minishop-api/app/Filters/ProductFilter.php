<?php

namespace App\Filters;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;

class ProductFilter
{
    public function __construct(private array $params) {}

    public function apply(Builder $query): Builder
    {
        $categories = $this->params['category'] ?? [];
        $brands = $this->params['brand'] ?? [];

        return $query
            ->when($categories, fn (Builder $q) => $q->whereIn(
                'category_id', Category::query()->whereIn('slug', $categories)->select('id')
            ))
            ->when($brands, fn (Builder $q) => $q->whereIn(
                'brand_id', Brand::query()->whereIn('slug', $brands)->select('id')
            ))
            ->when($this->params['search'] ?? null, fn (Builder $q, string $term) => $q->whereLike('name', "%{$term}%"))
            ->when(isset($this->params['min_price']), fn (Builder $q) => $q->where('price', '>=', (int) $this->params['min_price']))
            ->when(isset($this->params['max_price']), fn (Builder $q) => $q->where('price', '<=', (int) $this->params['max_price']))
            ->tap(fn (Builder $q) => $this->sort($q));
    }

    private function sort(Builder $query): void
    {
        // Luôn thêm id làm khóa phụ để phân trang ổn định.
        match ($this->params['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('id'),
        };
    }
}
