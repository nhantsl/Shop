<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

function shippingData(array $overrides = []): array
{
    return array_merge([
        'shipping_name' => 'Nguyen Van An',
        'shipping_phone' => '0912345678',
        'shipping_address' => '12 Pho Hue, Hai Ba Trung, Ha Noi',
    ], $overrides);
}

function addToCartDirect(User $user, Product $product, int $quantity): void
{
    $user->cartItems()->create(['product_id' => $product->id, 'quantity' => $quantity]);
}

it('places an order priced from the database, deducts stock and clears the cart', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $a = Product::factory()->create(['price' => 10000, 'stock' => 5]);
    $b = Product::factory()->create(['price' => 2500, 'stock' => 3]);
    addToCartDirect($user, $a, 2);
    addToCartDirect($user, $b, 1);
    $a->update(['price' => 12000]);   // giá đổi sau khi bỏ vào giỏ: phải tính theo giá hiện tại

    $this->postJson('/api/v1/orders', shippingData(['total' => 1]))   // 'total' từ client bị bỏ qua
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total', 26500)
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.items.0.unit_price', 12000);

    expect($a->fresh()->stock)->toBe(3)
        ->and($b->fresh()->stock)->toBe(2)
        ->and($user->cartItems()->count())->toBe(0)
        ->and(Order::count())->toBe(1);
});

it('requires auth, a verified email and a non-empty cart', function () {
    $this->postJson('/api/v1/orders', shippingData())->assertUnauthorized();

    Sanctum::actingAs(User::factory()->unverified()->create());
    $this->postJson('/api/v1/orders', shippingData())->assertForbidden();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/v1/orders', shippingData())->assertUnprocessable()->assertJsonValidationErrors('cart');
});

it('validates the shipping information', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/orders', shippingData(['shipping_phone' => '123', 'shipping_address' => 'ngan']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['shipping_phone', 'shipping_address']);
});

it('rolls back everything when any line is short of stock', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $ok = Product::factory()->create(['stock' => 5]);
    $short = Product::factory()->create(['stock' => 5]);
    addToCartDirect($user, $ok, 2);
    addToCartDirect($user, $short, 4);
    $short->update(['stock' => 1]);

    $this->postJson('/api/v1/orders', shippingData())->assertUnprocessable()->assertJsonValidationErrors('items');

    expect(Order::count())->toBe(0)
        ->and($ok->fresh()->stock)->toBe(5)
        ->and($short->fresh()->stock)->toBe(1)
        ->and($user->cartItems()->count())->toBe(2);
});

it('refuses inactive or deleted products in the cart', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $inactive = Product::factory()->create();
    $deleted = Product::factory()->create();
    addToCartDirect($user, $inactive, 1);
    addToCartDirect($user, $deleted, 1);
    $inactive->update(['is_active' => false]);
    $deleted->delete();

    $this->postJson('/api/v1/orders', shippingData())->assertUnprocessable()->assertJsonValidationErrors('items');

    expect(Order::count())->toBe(0);
});

it('never oversells the last item', function () {
    $product = Product::factory()->create(['stock' => 1]);
    [$first, $second] = User::factory()->count(2)->create();
    addToCartDirect($first, $product, 1);
    addToCartDirect($second, $product, 1);

    Sanctum::actingAs($first);
    $this->postJson('/api/v1/orders', shippingData())->assertCreated();

    Sanctum::actingAs($second);
    $this->postJson('/api/v1/orders', shippingData())->assertUnprocessable()->assertJsonValidationErrors('items');

    expect($product->fresh()->stock)->toBe(0)->and(Order::count())->toBe(1);
});

it('cancels an order, restores stock and refuses invalid transitions', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $product = Product::factory()->create(['stock' => 5]);
    addToCartDirect($user, $product, 2);
    $orderId = $this->postJson('/api/v1/orders', shippingData())->json('data.id');
    expect($product->fresh()->stock)->toBe(3);

    $this->postJson("/api/v1/orders/{$orderId}/cancel")
        ->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect($product->fresh()->stock)->toBe(5);

    $this->postJson("/api/v1/orders/{$orderId}/cancel")->assertUnprocessable();   // đã hủy rồi
    expect($product->fresh()->stock)->toBe(5);

    $completed = Order::factory()->for($user)->status(OrderStatus::Completed)->create();
    $this->postJson("/api/v1/orders/{$completed->id}/cancel")->assertUnprocessable();
});

it('hides orders from other users but not from admins', function () {
    $order = Order::factory()->for(User::factory()->create())->create();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson("/api/v1/orders/{$order->id}")->assertNotFound();
    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertNotFound();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson("/api/v1/orders/{$order->id}")->assertOk()->assertJsonPath('data.id', $order->id);
});

it("lists only the current user's orders", function () {
    $user = User::factory()->create();
    Order::factory()->count(2)->for($user)->create();
    Order::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/orders')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2);
});
