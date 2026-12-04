<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

class UpdateOrderStatusRequest extends UpdateOrderRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['status'][0] = 'required';

        return array_intersect_key($rules, array_flip(['status', 'tracking_number']));
    }
}
