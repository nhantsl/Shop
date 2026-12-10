<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

it('lists only active, non-deleted products with pagination', function () {
    Product::factory()->count(3)->create();
    Product::factory()->inactive()->create();
    Product::factory()->create()->delete();

    $this->getJson('/api/v1/products?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'price', 'in_stock', 'category', 'brand']], 'links', 'meta']);
});

it('combines filters with OR inside a group and AND between groups', function () {
    [$soda, $milk] = Category::factory()->count(2)->sequence(['slug' => 'soda'], ['slug' => 'milk'])->create();
    [$coca, $pepsi] = Brand::factory()->count(2)->sequence(['slug' => 'coca'], ['slug' => 'pepsi'])->create();

    foreach ([$soda, $milk] as $category) {
        foreach ([$coca, $pepsi] as $brand) {
            Product::factory()->for($category)->for($brand)->create();
        }
    }

    $count = fn (array $query) => count($this->getJson('/api/v1/products?'.http_build_query($query))->json('data'));

    expect($count([]))->toBe(4)
        ->and($count(['category' => ['soda'], 'brand' => ['coca', 'pepsi']]))->toBe(2)
        ->and($count(['category' => ['soda', 'milk'], 'brand' => ['coca']]))->toBe(2)
        ->and($count(['category' => ['soda'], 'brand' => ['coca']]))->toBe(1);
});

it('searches, filters by price range and sorts', function () {
    Product::factory()->create(['name' => 'Cola Zero', 'price' => 12000]);
    Product::factory()->create(['name' => 'Cola Classic', 'price' => 10000]);
    Product::factory()->create(['name' => 'Orange Juice', 'price' => 20000]);

    $names = fn (array $query) => collect($this->getJson('/api/v1/products?'.http_build_query($query))->json('data'))
        ->pluck('name')->all();

    expect($names(['search' => 'cola', 'sort' => 'price_asc']))->toBe(['Cola Classic', 'Cola Zero'])
        ->and($names(['min_price' => 11000, 'max_price' => 15000]))->toBe(['Cola Zero'])
        ->and($names(['sort' => 'price_desc']))->toBe(['Orange Juice', 'Cola Zero', 'Cola Classic']);
});

it('validates query parameters', function () {
    $this->getJson('/api/v1/products?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->getJson('/api/v1/products?min_price=5000&max_price=1000')->assertUnprocessable()->assertJsonValidationErrors('max_price');
    $this->getJson('/api/v1/products?sort=hack')->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->getJson('/api/v1/products?search=')->assertOk();
});

it('shows a product by slug and hides inactive or deleted ones', function () {
    $product = Product::factory()->create();
    $inactive = Product::factory()->inactive()->create();
    $deleted = Product::factory()->create();
    $deleted->delete();

    $this->getJson("/api/v1/products/{$product->slug}")->assertOk()->assertJsonPath('data.id', $product->id);
    $this->getJson("/api/v1/products/{$inactive->slug}")->assertNotFound();
    $this->getJson("/api/v1/products/{$deleted->slug}")->assertNotFound();
});

it('returns filter options with counts of active products', function () {
    $category = Category::factory()->create();
    Product::factory()->count(2)->for($category)->create();
    Product::factory()->inactive()->for($category)->create();

    $this->getJson('/api/v1/catalog/filters')
        ->assertOk()
        ->assertJsonPath('categories.0.products_count', 2);
});
