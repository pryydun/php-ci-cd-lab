<?php

declare(strict_types=1);

namespace App\Http\Requests\Cart;

use App\Http\Requests\EntityRequest;
use App\Models\Cart;

class SyncCartRequest extends EntityRequest
{
    protected string $model = Cart::class;

    public function rules(): array
    {
        return [
            'items' => ['present', 'array'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
