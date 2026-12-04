<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use Illuminate\Validation\Rule;

class UpdateOrderRequest extends StoreOrderRequest
{
    public function rules(): array
    {
        $rules = [
            'recipient_name' => ['sometimes', 'required', 'string', 'max:255'],
            'recipient_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'delivery_address' => ['sometimes', 'required', 'string', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(['new', 'confirmed', 'shipped', 'completed', 'cancelled'])],
            'tracking_number' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
        if ($this->routeIs('api.*')) {
            $rules += ['customer_id' => ['prohibited'], 'total' => ['prohibited'], 'checkout_key' => ['prohibited']];
        }

        return $rules;
    }
}
