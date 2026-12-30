<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->admin()->create());
});

function productPayload(array $overrides = []): array
{
    return array_merge([
        'category_id' => Category::factory()->create()->id,
        'brand_id' => Brand::factory()->create()->id,
        'name' => 'Nuoc cam ep',
        'description' => 'Nuoc cam ep nguyen chat',
        'price' => 15000,
        'stock' => 20,
        'image' => 'cam.jpg',
    ], $overrides);
}

it('lists inactive and deleted products for admins with a status filter', function () {
    Product::factory()->create();
    Product::factory()->inactive()->create();
    Product::factory()->create()->delete();

    $this->getJson('/api/v1/admin/products')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/admin/products?status=inactive')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/admin/products?status=deleted')->assertOk()->assertJsonPath('meta.total', 1);
});

it('creates a product with a server-generated unique slug', function () {
    $this->postJson('/api/v1/admin/products', productPayload(['slug' => 'hacked']))
        ->assertCreated()
        ->assertJsonPath('data.slug', 'nuoc-cam-ep')
        ->assertJsonPath('data.stock', 20)
        ->assertJsonPath('data.is_active', true);

    $this->postJson('/api/v1/admin/products', productPayload())
        ->assertCreated()
        ->assertJsonPath('data.slug', 'nuoc-cam-ep-2');
});

it('validates product input', function () {
    $this->postJson('/api/v1/admin/products', [
        'name' => '', 'price' => 0, 'stock' => -1, 'category_id' => 9999, 'image' => '../etc/passwd',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'price', 'stock', 'category_id', 'brand_id', 'image']);
});

it('updates a product without touching slug or stock', function () {
    $product = Product::factory()->create(['name' => 'Old', 'slug' => 'old', 'stock' => 7]);

    $this->putJson("/api/v1/admin/products/{$product->id}", [
        'name' => 'New name', 'price' => 9999, 'is_active' => false,
        'stock' => 999, 'slug' => 'changed',   // bị bỏ qua
    ])->assertOk()->assertJsonPath('data.name', 'New name');

    $product->refresh();

    expect($product->price)->toBe(9999)
        ->and($product->is_active)->toBeFalse()
        ->and($product->slug)->toBe('old')
        ->and($product->stock)->toBe(7);
});

it('soft deletes and restores a product', function () {
    $product = Product::factory()->create();

    $this->deleteJson("/api/v1/admin/products/{$product->id}")->assertNoContent();
    $this->getJson("/api/v1/products/{$product->slug}")->assertNotFound();
    $this->getJson("/api/v1/admin/products/{$product->id}")->assertOk()->assertJsonPath('data.deleted_at', fn ($v) => $v !== null);

    $this->postJson("/api/v1/admin/products/{$product->id}/restore")->assertOk();
    $this->getJson("/api/v1/products/{$product->slug}")->assertOk();
});

it('adjusts stock atomically and never goes below zero', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $this->postJson("/api/v1/admin/products/{$product->id}/stock", ['delta' => 5])
        ->assertOk()->assertJsonPath('data.stock', 15);
    $this->postJson("/api/v1/admin/products/{$product->id}/stock", ['delta' => -3])
        ->assertOk()->assertJsonPath('data.stock', 12);

    $this->postJson("/api/v1/admin/products/{$product->id}/stock", ['delta' => -13])
        ->assertUnprocessable()->assertJsonValidationErrors('delta');
    $this->postJson("/api/v1/admin/products/{$product->id}/stock", ['delta' => 0])
        ->assertUnprocessable()->assertJsonValidationErrors('delta');

    expect($product->fresh()->stock)->toBe(12);
});
