<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartItemService
{
    public function query(User $user): Builder
    {
        return CartItem::with(['cart.customer', 'variant.product'])->when(! $user->isAdmin(), fn (Builder $q) => $q->whereHas('cart', fn (Builder $c) => $c->where('customer_id', $user->id)));
    }

    public function save(?CartItem $item, array $data): CartItem
    {
        return DB::transaction(function () use ($item, $data): CartItem {
            $cart = Cart::lockForUpdate()->findOrFail($item?->cart_id ?? $data['cart_id']);
            if ($item) {
                $item = $cart->items()->lockForUpdate()->findOrFail($item->id);
            }
            $variant = ProductVariant::with('product')->lockForUpdate()->findOrFail($data['variant_id'] ?? $item->variant_id);
            if (! $variant->product->is_active || $variant->stock < $data['quantity']) {
                throw ValidationException::withMessages(['quantity' => 'Товар недоступний або недостатній залишок.']);
            }
            if ($cart->items()->where('variant_id', $variant->id)->when($item, fn (Builder $q) => $q->whereKeyNot($item->id))->exists()) {
                throw ValidationException::withMessages(['variant_id' => 'Цей варіант уже є в кошику.']);
            }
            $item ??= new CartItem(['cart_id' => $cart->id, 'added_at' => now()]);
            $item->fill(['variant_id' => $variant->id, 'quantity' => $data['quantity']])->save();

            return $item->refresh();
        });
    }

    public function delete(CartItem $item): void
    {
        DB::transaction(function () use ($item): void {
            Cart::lockForUpdate()->findOrFail($item->cart_id);
            CartItem::lockForUpdate()->findOrFail($item->id)->delete();
        });
    }
}
