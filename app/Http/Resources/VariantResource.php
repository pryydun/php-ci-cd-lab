<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'product_id' => $this->product_id, 'sku' => $this->sku,
            'size' => $this->size, 'color' => $this->color, 'price' => $this->price,
            'stock' => $this->stock, 'product' => new ProductResource($this->whenLoaded('product')),
        ];
    }
}
