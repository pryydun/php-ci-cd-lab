<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'default_address' => $this->default_address,
            'loyalty_code' => $this->loyalty_code,
            'is_active' => $this->is_active,
            'registered_at' => $this->registered_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'orders_count' => $this->whenCounted('orders'),
            'cart' => CartResource::make($this->whenLoaded('cart')),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
        ];
    }
}
