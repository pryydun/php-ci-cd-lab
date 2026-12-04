<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Http\Requests\EntityRequest;
use App\Models\Order;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends EntityRequest
{
    protected string $model = Order::class;

    public function rules(): array
    {
        $rules = [
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'checkout_key' => ['required', 'string', 'max:255'],
            'expected_total' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
        if ($this->routeIs('ui.*')) {
            $rules['customer_id'] = ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true)];
        } else {
            $rules += ['customer_id' => ['prohibited'], 'total' => ['prohibited'], 'status' => ['prohibited']];
        }

        return $rules;
    }
}
