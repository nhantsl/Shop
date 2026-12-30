<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

function addToCart(Product $product, int $quantity = 1, array $extra = [])
{
    return test()->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => $quantity] + $extra);
}

it('requires authentication', function () {
    app('auth')->forgetGuards();

    $this->getJson('/api/v1/cart')->assertUnauthorized();
});

it('adds items, merges quantities and always prices from the database', function () {
    $product = Product::factory()->create(['price' => 15000]);

    addToCart($product, 2, ['price' => 1])   // giá do client gửi bị bỏ qua
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price', 15000)
        ->assertJsonPath('data.items.0.quantity', 2)
        ->assertJsonPath('data.summary.subtotal', 30000);

    addToCart($product, 1)
        ->assertJsonPath('data.items.0.quantity', 3)
        ->assertJsonPath('data.summary.subtotal', 45000)
        ->assertJsonPath('data.summary.lines', 1);
});

it('enforces the per-item limit and the stock', function () {
    $plenty = Product::factory()->create(['stock' => 50]);
    $few = Product::factory()->create(['stock' => 3]);
    $none = Product::factory()->outOfStock()->create();

    addToCart($plenty, 11)->assertUnprocessable()->assertJsonValidationErrors('quantity');
    addToCart($few, 4)->assertUnprocessable()->assertJsonValidationErrors('quantity');
    addToCart($none, 1)->assertUnprocessable()->assertJsonValidationErrors('quantity');

    addToCart($few, 2)->assertOk();
    addToCart($few, 2)->assertUnprocessable();   // 2 + 2 > stock 3
});

it('limits the number of lines in the cart', function () {
    config(['shop.max_cart_lines' => 2]);

    addToCart(Product::factory()->create())->assertOk();
    addToCart(Product::factory()->create())->assertOk();
    addToCart(Product::factory()->create())->assertUnprocessable()->assertJsonValidationErrors('product_id');
});

it('rejects inactive, deleted and unknown products', function () {
    $inactive = Product::factory()->inactive()->create();
    $deleted = Product::factory()->create();
    $deleted->delete();

    addToCart($inactive)->assertUnprocessable()->assertJsonValidationErrors('product_id');
    addToCart($deleted)->assertUnprocessable()->assertJsonValidationErrors('product_id');
    $this->postJson('/api/v1/cart/items', ['product_id' => 99999, 'quantity' => 1])->assertUnprocessable();
});

it('updates, removes and clears items', function () {
    $a = Product::factory()->create();
    $b = Product::factory()->create();
    addToCart($a);
    addToCart($b);

    $this->putJson("/api/v1/cart/items/{$a->id}", ['quantity' => 5])
        ->assertOk()->assertJsonPath('data.items.0.quantity', 5);
    $this->putJson('/api/v1/cart/items/99999', ['quantity' => 1])->assertNotFound();

    $this->deleteJson("/api/v1/cart/items/{$a->id}")->assertOk()->assertJsonPath('data.summary.lines', 1);
    $this->deleteJson("/api/v1/cart/items/{$a->id}")->assertOk();   // idempotent

    $this->deleteJson('/api/v1/cart')->assertOk()->assertJsonPath('data.summary.lines', 0);
});

it('flags unavailable lines, excludes them from the subtotal and still lets the user remove them', function () {
    $soldOut = Product::factory()->create(['stock' => 5, 'price' => 10000]);
    $removed = Product::factory()->create(['price' => 20000]);
    $fine = Product::factory()->create(['price' => 5000]);
    addToCart($soldOut, 2);
    addToCart($removed, 1);
    addToCart($fine, 1);

    $soldOut->update(['stock' => 1]);
    $removed->delete();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.items.0.issue', 'insufficient_stock')
        ->assertJsonPath('data.items.1.issue', 'unavailable')
        ->assertJsonPath('data.items.2.available', true)
        ->assertJsonPath('data.summary.subtotal', 5000)
        ->assertJsonPath('data.summary.has_issues', true);

    $this->deleteJson("/api/v1/cart/items/{$removed->id}")->assertOk()->assertJsonPath('data.summary.lines', 2);
});

it('keeps carts private to each user', function () {
    addToCart(Product::factory()->create());

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/cart')->assertOk()->assertJsonPath('data.summary.lines', 0);
});
