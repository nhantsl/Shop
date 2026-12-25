<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    /** @param array{shipping_name: string, shipping_phone: string, shipping_address: string} $shipping */
    public function handle(User $user, array $shipping): Order
    {
        return DB::transaction(function () use ($user, $shipping) {
            $cartItems = $user->cartItems()->with('product')->orderBy('product_id')->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Giỏ hàng đang trống.']);
            }

            // Khóa các dòng sản phẩm (thứ tự id cố định để tránh deadlock) và đọc giá/kho mới nhất.
            $products = Product::query()
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $this->assertAvailable($cartItems, $products);

            $order = Order::create([
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'total' => $cartItems->sum(fn ($item) => $products[$item->product_id]->price * $item->quantity),
                'shipping_name' => $shipping['shipping_name'],
                'shipping_phone' => $shipping['shipping_phone'],
                'shipping_address' => $shipping['shipping_address'],
            ]);

            foreach ($cartItems as $item) {
                $product = $products[$item->product_id];

                // Chốt chặn thứ hai: trừ kho có điều kiện, không bao giờ xuống dưới 0.
                $updated = Product::whereKey($product->id)
                    ->where('stock', '>=', $item->quantity)
                    ->decrement('stock', $item->quantity);

                if ($updated === 0) {
                    throw ValidationException::withMessages([
                        'items' => ["{$product->name}: không đủ hàng."],
                    ]);
                }

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item->quantity,
                ]);
            }

            $user->cartItems()->delete();

            return $order->load('items');
        });
    }

    private function assertAvailable($cartItems, $products): void
    {
        $messages = [];

        foreach ($cartItems as $item) {
            $product = $products->get($item->product_id);
            $name = $item->product->name;

            if (! $product || ! $product->is_active) {
                $messages[] = "{$name}: sản phẩm không còn được bán.";
            } elseif ($product->stock < $item->quantity) {
                $messages[] = $product->stock > 0
                    ? "{$name}: chỉ còn {$product->stock} sản phẩm."
                    : "{$name}: đã hết hàng.";
            }
        }

        if ($messages) {
            throw ValidationException::withMessages(['items' => $messages]);
        }
    }
}
