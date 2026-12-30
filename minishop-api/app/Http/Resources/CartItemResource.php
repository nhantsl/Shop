<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->product;

        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image_url' => $product->image ? asset('images/products/'.$product->image) : null,
            'unit_price' => $product->price,
            'quantity' => $this->quantity,
            'line_total' => $this->lineTotal(),
            'stock' => $product->stock,
            'available' => $this->isAvailable(),
            'issue' => match (true) {
                $product->trashed() || ! $product->is_active => 'unavailable',
                $product->stock < $this->quantity => 'insufficient_stock',
                default => null,
            },
        ];
    }
}
