<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function add(User $user, int $productId, int $quantity): void
    {
        $product = $this->sellableProduct($productId);

        DB::transaction(function () use ($user, $product, $quantity) {
            $item = $user->cartItems()->firstOrNew(['product_id' => $product->id]);

            if (! $item->exists && $user->cartItems()->count() >= config('shop.max_cart_lines')) {
                throw ValidationException::withMessages([
                    'product_id' => 'Giỏ hàng đã đạt tối đa '.config('shop.max_cart_lines').' sản phẩm khác nhau.',
                ]);
            }

            $item->quantity = ($item->quantity ?? 0) + $quantity;
            $this->assertQuantityAllowed($product, $item->quantity);
            $item->save();
        });
    }

    public function setQuantity(User $user, int $productId, int $quantity): void
    {
        $item = $user->cartItems()->where('product_id', $productId)->firstOrFail();

        $this->assertQuantityAllowed($this->sellableProduct($productId), $quantity);
        $item->update(['quantity' => $quantity]);
    }

    public function remove(User $user, int $productId): void
    {
        $user->cartItems()->where('product_id', $productId)->delete();
    }

    public function clear(User $user): void
    {
        $user->cartItems()->delete();
    }

    private function sellableProduct(int $productId): Product
    {
        return Product::query()->active()->find($productId)
            ?? throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm không tồn tại hoặc đã ngừng bán.',
            ]);
    }

    private function assertQuantityAllowed(Product $product, int $quantity): void
    {
        $limit = config('shop.max_quantity_per_item');

        if ($quantity > $limit) {
            throw ValidationException::withMessages([
                'quantity' => "Tối đa {$limit} sản phẩm cho mỗi loại.",
            ]);
        }

        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => $product->stock > 0
                    ? "Chỉ còn {$product->stock} sản phẩm trong kho."
                    : 'Sản phẩm đã hết hàng.',
            ]);
        }
    }
}
