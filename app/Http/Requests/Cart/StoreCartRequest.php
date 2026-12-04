<?php

declare(strict_types=1);

namespace App\Http\Requests\Cart;

use App\Http\Requests\EntityRequest;
use App\Models\Cart;
use Illuminate\Validation\Rule;

class StoreCartRequest extends EntityRequest
{
    protected string $model = Cart::class;

    protected function prepareForValidation(): void
    {
        if (! $this->routeIs('api.*')) {
            $this->merge(['variants' => $this->input('variants', [])]);
        }
    }

    public function rules(): array
    {
        if ($this->routeIs('api.*')) {
            return ['currency' => ['sometimes', 'required', Rule::in(['UAH'])], 'customer_id' => ['prohibited']];
        }
        $rules = [
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true), Rule::unique('carts', 'customer_id')->ignore($this->record())],
            'variants' => ['present', 'array'],
            'variants.*' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'quantities' => ['required', 'array'],
        ];
        foreach ((array) $this->input('variants', []) as $id) {
            if (is_numeric($id)) {
                $rules['quantities.'.$id] = ['required', 'integer', 'min:1', 'max:100000'];
            }
        }

        return $rules;
    }
}
