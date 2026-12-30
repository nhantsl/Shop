<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'quantity'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // withTrashed: vẫn hiển thị và cho xóa dòng có sản phẩm đã bị soft delete.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function isAvailable(): bool
    {
        $product = $this->product;

        return $product->is_active && ! $product->trashed() && $product->stock >= $this->quantity;
    }

    public function lineTotal(): int
    {
        return $this->product->price * $this->quantity;
    }
}
