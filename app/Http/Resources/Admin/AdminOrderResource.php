<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;

class AdminOrderResource extends OrderResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'updated_at' => $this->updated_at,
        ];
    }
}
