<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function query(User $user): Builder
    {
        return Order::with(['customer', 'items.variant.product'])->when(! $user->isAdmin(), fn (Builder $q) => $q->where('customer_id', $user->id));
    }

    public function checkout(User $customer, array $validated): Order
    {
        return DB::transaction(function () use ($customer, $validated) {
            $existing = Order::where(
                'checkout_key',
                $validated['checkout_key']
            )->first();

            if ($existing !== null) {
                abort_unless(
                    $existing->customer_id === $customer->id,
                    409
                );

                return $existing;
            }

            $cart = $customer->cart()
                ->lockForUpdate()
                ->first();

            if ($cart === null) {
                throw ValidationException::withMessages([
                    'cart' => 'Кошик порожній',
                ]);
            }

            // Recheck after the cart lock: a concurrent checkout may have completed.
            $existing = Order::where('checkout_key', $validated['checkout_key'])->first();
            if ($existing !== null) {
                abort_unless($existing->customer_id === $customer->id, 409);

                return $existing;
            }
            $cart->load(['variants' => fn ($q) => $q->orderBy('product_variants.id')]);

            if ($cart->variants->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Кошик порожній',
                ]);
            }

            $totalCents = 0;
            $items = [];

            foreach ($cart->variants as $variant) {
                $quantity = (int) $variant->pivot->quantity;
                $variant = ProductVariant::with('product')->lockForUpdate()->findOrFail($variant->id);

                if (! $variant->product->is_active
                    || $quantity < 1
                    || $variant->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => 'Товар недоступний або недостатній залишок',
                    ]);
                }

                $priceCents = (int) round(
                    (float) $variant->price * 100
                );

                $totalCents += $priceCents * $quantity;

                $items[] = [
                    'variant_id' => $variant->id,
                    'quantity' => $quantity,
                    'unit_price' => $variant->price,
                    'product_label' => Str::limit(
                        $variant->product->name
                            .' / '.$variant->size
                            .' / '.$variant->color,
                        255,
                        ''
                    ),
                ];
            }

            if ($totalCents !== (int) round(
                (float) $validated['expected_total'] * 100
            )) {
                throw ValidationException::withMessages([
                    'expected_total' => 'Вартість змінилася. Перевірте кошик',
                ]);
            }

            $order = $customer->orders()->create([
                'status' => 'new',
                'recipient_name' => $validated['recipient_name'],
                'recipient_phone' => $validated['recipient_phone'],
                'delivery_address' => $validated['delivery_address'],
                'checkout_key' => $validated['checkout_key'],
                'total' => $totalCents / 100,
            ]);

            foreach ($items as $item) {
                $updated = ProductVariant::whereKey($item['variant_id'])
                    ->where('stock', '>=', $item['quantity'])
                    ->decrement('stock', $item['quantity']);

                if ($updated !== 1) {
                    throw ValidationException::withMessages([
                        'stock' => 'Недостатньо товару на складі',
                    ]);
                }

                $order->items()->create($item);
            }

            $cart->variants()->sync([]);

            return $order;
        }, 3);

    }

    public function updateStatus(Order $record, array $validated): Order
    {
        return DB::transaction(function () use ($record, $validated) {
            $order = Order::with('items')
                ->lockForUpdate()
                ->findOrFail($record->id);

            $transitions = [
                'new' => ['confirmed', 'cancelled'],
                'confirmed' => ['shipped', 'cancelled'],
                'shipped' => ['completed'],
                'completed' => [],
                'cancelled' => [],
            ];

            if (! in_array(
                $validated['status'],
                $transitions[$order->status] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Недопустима зміна статусу',
                ]);
            }

            $updated = Order::whereKey($order->id)
                ->where('status', $order->status)
                ->update($validated);

            abort_unless($updated === 1, 409);

            if ($validated['status'] === 'cancelled') {
                foreach ($order->items as $item) {
                    ProductVariant::whereKey($item->variant_id)
                        ->increment('stock', $item->quantity);
                }
            }

            return $order->refresh();
        }, 3);

    }

    public function update(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data): Order {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (in_array($order->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['status' => 'Завершене або скасоване замовлення не редагується.']);
            }
            if (isset($data['status']) && $order->status !== $data['status']) {
                $this->updateStatus($order, array_intersect_key($data, array_flip(['status', 'tracking_number'])));
            }
            $order->update(array_diff_key($data, ['status' => true]));

            return $order->refresh();
        });
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'cancelled') {
                throw ValidationException::withMessages(['record' => 'Видалення можливе лише після скасування замовлення та повернення залишків.', 'status' => 'Спочатку скасуйте замовлення.']);
            }
            $order->delete();
        });
    }
}
