<?php

declare(strict_types=1);

namespace App\Http\Requests\OrderItem;

use App\Http\Requests\EntityRequest;
use App\Models\OrderItem;

class StoreOrderItemRequest extends EntityRequest
{
    protected string $model = OrderItem::class;

    public function rules(): array
    {
        $rules = ['quantity' => ['required', 'integer', 'min:1', 'max:100000']];
        if (! $this->record()) {
            $rules += ['order_id' => ['required', 'integer', 'exists:orders,id'], 'variant_id' => ['required', 'integer', 'exists:product_variants,id']];
        } elseif ($this->routeIs('api.*')) {
            $rules += ['order_id' => ['prohibited'], 'variant_id' => ['prohibited']];
        }
        if ($this->routeIs('api.*')) {
            $rules += ['unit_price' => ['prohibited'], 'product_label' => ['prohibited']];
        }

        return $rules;
    }
}
