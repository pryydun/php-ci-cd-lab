<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->is_active
                && in_array($user->role, ['admin', 'customer'], true),
            403
        );

        $query = Order::with('items.variant.product')
            ->latest('id');

        if ($user->role !== 'admin') {
            $query->where('customer_id', $user->id);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $order = Order::with('items.variant.product')
            ->findOrFail((int) $id);

        $user = $request->user();

        abort_unless(
            $user->is_active && (
                $user->role === 'admin'
                || (
                    $user->role === 'customer'
                    && $order->customer_id === $user->id
                )
            ),
            403
        );

        return response()->json([
            'status' => 'success',
            'data' => $order,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $customer = $request->user();

        abort_unless(
            $customer->role === 'customer'
                && $customer->is_active,
            403
        );

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'checkout_key' => ['required', 'string', 'max:255'],
            'expected_total' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $order = DB::transaction(function () use ($customer, $validated) {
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

        $created = $order->wasRecentlyCreated;

        return response()->json([
            'status' => $created ? 'created' : 'success',
            'data' => $order->load('items.variant.product'),
        ], $created ? 201 : 200);
    }

    public function updateStatus(
        Request $request,
        string $id
    ): JsonResponse {
        abort_unless(
            $request->user()->role === 'admin'
                && $request->user()->is_active,
            403
        );

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'confirmed',
                    'shipped',
                    'completed',
                    'cancelled',
                ]),
            ],
            'tracking_number' => ['nullable', 'string', 'max:255'],
        ]);

        $order = DB::transaction(function () use ($id, $validated) {
            $order = Order::with('items')
                ->lockForUpdate()
                ->findOrFail((int) $id);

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

        return response()->json([
            'status' => 'success',
            'data' => $order->load('items.variant.product'),
        ]);
    }
}
