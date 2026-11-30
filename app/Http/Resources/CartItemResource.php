<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cart_id' => $this->cart_id,
            'variant_id' => $this->variant_id,
            'quantity' => $this->quantity,
            'added_at' => $this->added_at?->toISOString(),
            'variant' => VariantResource::make($this->whenLoaded('variant')),
        ];
    }
}
