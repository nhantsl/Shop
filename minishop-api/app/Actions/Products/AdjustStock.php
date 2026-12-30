<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class AdjustStock
{
    public function handle(Product $product, int $delta): Product
    {
        if ($delta > 0) {
            $product->increment('stock', $delta);   // UPDATE nguyên tử: stock = stock + ?
        } else {
            $amount = abs($delta);

            $updated = Product::whereKey($product->id)
                ->where('stock', '>=', $amount)
                ->decrement('stock', $amount);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'delta' => 'Tồn kho hiện tại không đủ để giảm số lượng này.',
                ]);
            }
        }

        return $product->refresh();
    }
}
