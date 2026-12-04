<?php

declare(strict_types=1);

namespace App\Http\Requests\CartItem;

use App\Http\Requests\EntityRequest;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreCartItemRequest extends EntityRequest
{
    protected string $model = CartItem::class;

    public function authorize(): bool
    {
        if (! parent::authorize()) {
            return false;
        }
        $id = $this->input('cart_id');
        if (is_scalar($id) && ctype_digit((string) $id)) {
            $cart = Cart::find((int) $id);
            if ($cart !== null) {
                return Gate::allows('update', $cart);
            }
        }

        return true;
    }

    public function rules(): array
    {
        $rules = ['quantity' => ['required', 'integer', 'min:1', 'max:100000']];
        if ($this->record() && $this->routeIs('api.*')) {
            return $rules + ['cart_id' => ['prohibited'], 'variant_id' => ['prohibited']];
        }

        return $rules + [
            'cart_id' => ['required', 'integer', 'exists:carts,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id', Rule::unique('cart_items', 'variant_id')->where('cart_id', $this->input('cart_id'))->ignore($this->record())],
        ];
    }
}
