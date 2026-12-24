<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\CartItem;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $available = $this->resource->filter->isAvailable();

        return [
            'items' => CartItemResource::collection($this->resource),
            'summary' => [
                'lines' => $this->resource->count(),
                'items_count' => $this->resource->sum('quantity'),
                // Chỉ tính các dòng còn đặt được.
                'subtotal' => $available->sum(fn (CartItem $item) => $item->lineTotal()),
                'has_issues' => $available->count() !== $this->resource->count(),
            ],
        ];
    }
}
