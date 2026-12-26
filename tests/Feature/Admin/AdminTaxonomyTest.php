<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

dataset('taxonomies', [
    'categories' => ['categories', Category::class],
    'brands' => ['brands', Brand::class],
]);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->admin()->create());
});

it('lists items with product counts', function (string $path, string $model) {
    $item = $model::factory()->create();
    Product::factory()->count(2)->for($item)->create();

    $this->getJson("/api/v1/admin/{$path}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.products_count', 2);
})->with('taxonomies');

it('creates an item with a generated unique slug and a unique name', function (string $path, string $model) {
    $this->postJson("/api/v1/admin/{$path}", ['name' => 'Nước', 'slug' => 'hacked'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'nuoc');

    $this->postJson("/api/v1/admin/{$path}", ['name' => 'Nuoc'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'nuoc-2');

    $this->postJson("/api/v1/admin/{$path}", ['name' => 'Nuoc'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
})->with('taxonomies');

it('renames an item without changing its slug', function (string $path, string $model) {
    $item = $model::factory()->create(['name' => 'Old', 'slug' => 'old']);
    $model::factory()->create(['name' => 'Taken']);

    $this->putJson("/api/v1/admin/{$path}/{$item->id}", ['name' => 'New'])
        ->assertOk()
        ->assertJsonPath('data.name', 'New');
    expect($item->fresh()->slug)->toBe('old');

    $this->putJson("/api/v1/admin/{$path}/{$item->id}", ['name' => 'New'])->assertOk();   // giữ nguyên tên không bị báo trùng
    $this->putJson("/api/v1/admin/{$path}/{$item->id}", ['name' => 'Taken'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
})->with('taxonomies');

it('refuses to delete an item that still has products, even deleted ones', function (string $path, string $model) {
    $used = $model::factory()->create();
    $product = Product::factory()->for($used)->create();

    $this->deleteJson("/api/v1/admin/{$path}/{$used->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('taxonomy');

    $product->delete();   // xóa mềm vẫn giữ khóa ngoại
    $this->deleteJson("/api/v1/admin/{$path}/{$used->id}")->assertUnprocessable();

    $empty = $model::factory()->create();
    $this->deleteJson("/api/v1/admin/{$path}/{$empty->id}")->assertNoContent();

    expect($model::count())->toBe(1);
})->with('taxonomies');
