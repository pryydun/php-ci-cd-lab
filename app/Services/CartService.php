<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function query(User $user): Builder
    {
        return Cart::with(['customer', 'variants.product', 'items.variant.product'])->when(! $user->isAdmin(), fn (Builder $q) => $q->where('customer_id', $user->id));
    }

    public function create(User $customer, array $data = []): Cart
    {
        return DB::transaction(function () use ($customer, $data): Cart {
            User::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            return $customer->cart()->firstOrCreate([], ['currency' => $data['currency'] ?? 'UAH']);
        });
    }

    public function saveSelection(Cart $cart, array $data): Cart
    {
        return DB::transaction(function () use ($cart, $data): Cart {
            User::whereKey($data['customer_id'])->lockForUpdate()->firstOrFail();
            if ($cart->exists) {
                $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            }
            $cart->fill(['customer_id' => $data['customer_id'], 'currency' => 'UAH'])->save();
            $items = array_map(fn ($id) => ['variant_id' => $id, 'quantity' => $data['quantities'][$id]], $data['variants']);
            try {
                $this->syncItems($cart, $items);
            } catch (ValidationException $exception) {
                $errors = [];
                foreach ($exception->errors() as $key => $messages) {
                    $index = (int) explode('.', $key)[1];
                    $errors['quantities.'.$items[$index]['variant_id']] = $messages;
                }
                throw ValidationException::withMessages($errors);
            }

            return $cart;
        });
    }

    public function syncForCustomer(User $customer, array $items, bool $create): Cart
    {
        return DB::transaction(function () use ($customer, $items, $create): Cart {
            User::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $cart = $create ? $this->create($customer) : $customer->cart()->lockForUpdate()->firstOrFail();
            $this->syncItems($cart, $items);

            return $cart;
        });
    }

    public function update(Cart $cart, array $data): Cart
    {
        return DB::transaction(function () use ($cart, $data): Cart {
            $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            $cart->update(array_intersect_key($data, ['currency' => true]));

            return $cart;
        });
    }

    public function delete(Cart $cart): void
    {
        DB::transaction(fn () => Cart::lockForUpdate()->findOrFail($cart->id)->delete());
    }

    public function syncItems(Cart $cart, array $items): void
    {
        $variants = ProductVariant::with('product')
            ->whereIn(
                'id',
                array_column($items, 'variant_id')
            )
            ->orderBy('id')->lockForUpdate()->get()
            ->keyBy('id');

        $pivot = [];

        foreach ($items as $index => $item) {
            $variant = $variants->get($item['variant_id']);

            if (! $variant || ! $variant->product->is_active) {
                throw ValidationException::withMessages([
                    "items.$index.variant_id" => 'Товар недоступний',
                ]);
            }

            if ($item['quantity'] > $variant->stock) {
                throw ValidationException::withMessages([
                    "items.$index.quantity" => 'Недостатньо товару на складі',
                ]);
            }

            $pivot[$variant->id] = [
                'quantity' => $item['quantity'],
            ];
        }

        $cart->variants()->sync($pivot);
    }

    public function summary(
        ?Cart $cart,
        int $status = 200
    ): array {
        $totalCents = 0;
        $totalQuantity = 0;
        $items = [];

        if ($cart !== null) {
            $cart->loadMissing('variants.product');

            foreach ($cart->variants as $variant) {
                $quantity = (int) $variant->pivot->quantity;
                $priceCents = (int) round(
                    (float) $variant->price * 100
                );

                $subtotal = $priceCents * $quantity;

                $totalQuantity += $quantity;
                $totalCents += $subtotal;

                $items[] = [
                    'variant_id' => $variant->id,
                    'sku' => $variant->sku,
                    'name' => $variant->product->name,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'price' => $variant->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal / 100,
                ];
            }
        }

        return [
            'status' => $status === 201 ? 'created' : 'success',
            'data' => $cart,
            'items' => $items,
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalCents / 100,
        ];
    }
}
