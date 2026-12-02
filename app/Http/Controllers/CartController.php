<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        $cart = $customer->cart()
            ->with('variants.product')
            ->first();

        return $this->cartResponse($cart);
    }

    public function store(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        Gate::forUser($customer)->authorize('create', Cart::class);
        $items = $this->validateItems($request);

        $cart = DB::transaction(function () use ($customer, $items) {
            $cart = $customer->cart()->firstOrCreate(
                [],
                ['currency' => 'UAH']
            );

            $this->syncItems($cart, $items);

            return $cart;
        });

        return $this->cartResponse(
            $cart,
            $cart->wasRecentlyCreated ? 201 : 200
        );
    }

    public function update(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        $items = $this->validateItems($request);

        $cart = DB::transaction(function () use ($customer, $items) {
            $cart = $customer->cart()->firstOrFail();
            Gate::forUser($customer)->authorize('update', $cart);

            $this->syncItems($cart, $items);

            return $cart;
        });

        return $this->cartResponse($cart);
    }

    private function customer(Request $request): User
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('viewAny', Cart::class);
        abort_unless($user instanceof User && $user->role === 'customer', 403);

        return $user;
    }

    private function validateItems(Request $request): array
    {
        $validated = $request->validate([
            'items' => ['present', 'array'],
            'items.*.variant_id' => [
                'required',
                'integer',
                'distinct',
                'exists:product_variants,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        return $validated['items'];
    }

    private function syncItems(Cart $cart, array $items): void
    {
        $variants = ProductVariant::with('product')
            ->whereIn(
                'id',
                array_column($items, 'variant_id')
            )
            ->get()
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

    private function cartResponse(
        ?Cart $cart,
        int $status = 200
    ): JsonResponse {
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

        return response()->json([
            'status' => $status === 201 ? 'created' : 'success',
            'data' => $cart,
            'items' => $items,
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalCents / 100,
        ], $status);
    }
}
