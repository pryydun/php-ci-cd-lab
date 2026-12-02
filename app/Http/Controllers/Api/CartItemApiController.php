<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class CartItemApiController extends Controller
{
    #[OA\Get(
        path: '/cart-items',
        summary: 'Список із пагінацією',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartItemCollection')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(Request $request)
    {
        Gate::authorize('viewAny', CartItem::class);
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = CartItem::with(['cart', 'variant.product'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->whereHas('cart', fn ($cart) => $cart->where('customer_id', $request->user()->id)));

        return CartItemResource::collection($query->latest('id')->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    #[OA\Post(
        path: '/cart-items',
        summary: 'Створити запис',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartItemInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(Request $request)
    {
        Gate::authorize('create', CartItem::class);
        $data = $request->validate([
            'cart_id' => ['required', 'integer', 'exists:carts,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $item = DB::transaction(function () use ($data) {
            $cart = Cart::lockForUpdate()->findOrFail($data['cart_id']);
            Gate::authorize('update', $cart);
            $variant = ProductVariant::with('product')->lockForUpdate()->findOrFail($data['variant_id']);
            $this->checkStock($variant, (int) $data['quantity']);
            if ($cart->items()->where('variant_id', $variant->id)->exists()) {
                throw ValidationException::withMessages(['variant_id' => 'Цей варіант уже є в кошику. Оновіть кількість наявної позиції.']);
            }

            return $cart->items()->create(['variant_id' => $variant->id, 'quantity' => $data['quantity'], 'added_at' => now()]);
        });

        return CartItemResource::make($item->load('variant.product'))->response()->setStatusCode(201);
    }

    #[OA\Get(
        path: '/cart-items/{cartItem}',
        summary: 'Перегляд запису',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cartItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(CartItem $cartItem)
    {
        Gate::authorize('view', $cartItem);

        return CartItemResource::make($cartItem->load('variant.product'));
    }

    #[OA\Put(
        path: '/cart-items/{cartItem}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cartItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartItemUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/cart-items/{cartItem}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cartItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartItemUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(Request $request, CartItem $cartItem)
    {
        Gate::authorize('update', $cartItem);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'cart_id' => ['prohibited'],
            'variant_id' => ['prohibited'],
        ]);
        $item = DB::transaction(function () use ($cartItem, $data) {
            $cart = Cart::lockForUpdate()->findOrFail($cartItem->cart_id);
            Gate::authorize('update', $cart);
            $item = $cart->items()->lockForUpdate()->findOrFail($cartItem->id);
            $variant = ProductVariant::with('product')->lockForUpdate()->findOrFail($item->variant_id);
            $this->checkStock($variant, (int) $data['quantity']);
            $item->update($data);

            return $item;
        });

        return CartItemResource::make($item->load('variant.product'));
    }

    #[OA\Delete(
        path: '/cart-items/{cartItem}',
        summary: 'Видалити або архівувати запис',
        tags: ['CartItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cartItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(CartItem $cartItem)
    {
        Gate::authorize('delete', $cartItem);
        DB::transaction(function () use ($cartItem) {
            $cart = Cart::lockForUpdate()->findOrFail($cartItem->cart_id);
            Gate::authorize('update', $cart);
            $cart->items()->lockForUpdate()->findOrFail($cartItem->id)->delete();
        });

        return response()->noContent();
    }

    private function checkStock(ProductVariant $variant, int $quantity): void
    {
        if (! $variant->product->is_active || $variant->stock < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Товар недоступний або недостатній залишок.']);
        }
    }
}
