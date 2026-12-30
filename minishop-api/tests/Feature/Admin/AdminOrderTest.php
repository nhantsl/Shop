<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Sanctum::actingAs(User::factory()->admin()->create());
});

it('lists orders of all customers with an optional status filter', function () {
    Order::factory()->count(2)->create();
    Order::factory()->status(OrderStatus::Shipping)->create();

    $this->getJson('/api/v1/admin/orders')
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonStructure(['data' => [['id', 'status', 'total', 'items_count', 'customer' => ['id', 'name', 'email']]]]);

    $this->getJson('/api/v1/admin/orders?status=shipping')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/admin/orders?status=bogus')->assertUnprocessable()->assertJsonValidationErrors('status');
});

it('shows an order with its items and customer', function () {
    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => Product::factory()->create()->id,
        'product_name' => 'Cola',
        'unit_price' => 10000,
        'quantity' => 2,
    ]);

    $this->getJson("/api/v1/admin/orders/{$order->id}")
        ->assertOk()
        ->assertJsonPath('data.items.0.name', 'Cola')
        ->assertJsonPath('data.customer.id', $order->user_id);
});

it('moves an order through the valid status flow only', function () {
    $order = Order::factory()->create();
    $patch = fn (string $status) => $this->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => $status]);

    $patch('completed')->assertUnprocessable()->assertJsonValidationErrors('status');   // không được bỏ bước
    $patch('confirmed')->assertOk()->assertJsonPath('data.status', 'confirmed');
    $patch('shipping')->assertOk();
    $patch('completed')->assertOk()->assertJsonPath('data.status', 'completed');
    $patch('cancelled')->assertUnprocessable();   // đơn đã hoàn tất không hủy được
    $patch('pending')->assertUnprocessable();
});

it('restores stock when an admin cancels an order', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => $product->price,
        'quantity' => 2,
    ]);

    $this->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    expect($product->fresh()->stock)->toBe(5);
});
