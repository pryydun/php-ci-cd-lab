<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class CartApiController extends Controller
{
    #[OA\Get(
        path: '/carts',
        summary: 'Список із пагінацією',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartCollection')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Cart::class);
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = Cart::with(['customer', 'items.variant.product'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('customer_id', $request->user()->id));

        return CartResource::collection($query->latest('id')->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    #[OA\Post(
        path: '/carts',
        summary: 'Створити запис',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 200, description: 'Повторний запит: уже наявний запис', content: new OA\JsonContent(ref: '#/components/schemas/CartResponse')),
        ]
    )]
    public function store(Request $request)
    {
        Gate::authorize('create', Cart::class);
        abort_unless($request->user()->role === 'customer', 403);
        $data = $request->validate($this->rules());
        $cart = DB::transaction(function () use ($request, $data) {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            return $request->user()->cart()->firstOrCreate([], ['currency' => $data['currency'] ?? 'UAH']);
        });
        $status = $cart->wasRecentlyCreated ? 201 : 200;

        return CartResource::make($cart->load(['customer', 'items.variant.product']))->response()->setStatusCode($status);
    }

    #[OA\Get(
        path: '/carts/{cart}',
        summary: 'Перегляд запису',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cart', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(Cart $cart)
    {
        Gate::authorize('view', $cart);

        return CartResource::make($cart->load(['customer', 'items.variant.product']));
    }

    #[OA\Put(
        path: '/carts/{cart}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cart', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/carts/{cart}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cart', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CartUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/CartResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(Request $request, Cart $cart)
    {
        Gate::authorize('update', $cart);
        $data = $request->validate($this->rules());
        DB::transaction(function () use ($cart, $data) {
            $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            Gate::authorize('update', $cart);
            $cart->update($data);
        });

        return CartResource::make($cart->refresh()->load(['customer', 'items.variant.product']));
    }

    #[OA\Delete(
        path: '/carts/{cart}',
        summary: 'Видалити або архівувати запис',
        tags: ['Cart'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'cart', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(Cart $cart)
    {
        Gate::authorize('delete', $cart);
        DB::transaction(function () use ($cart) {
            $cart = Cart::lockForUpdate()->findOrFail($cart->id);
            Gate::authorize('delete', $cart);
            $cart->delete();
        });

        return response()->noContent();
    }

    private function rules(): array
    {
        return [
            'currency' => ['sometimes', 'required', Rule::in(['UAH'])],
            'customer_id' => ['prohibited'],
        ];
    }
}
