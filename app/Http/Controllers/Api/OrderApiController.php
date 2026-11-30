<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderController;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class OrderApiController extends Controller
{
    #[OA\Get(
        path: '/orders',
        summary: 'Список із пагінацією',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderCollection')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = Order::with(['customer', 'items.variant.product'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('customer_id', $request->user()->id));

        return OrderResource::collection($query->latest('id')->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    #[OA\Post(
        path: '/orders',
        summary: 'Оформити замовлення з власного кошика атомарно',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 200, description: 'Повторний запит: уже наявний запис', content: new OA\JsonContent(ref: '#/components/schemas/OrderResponse')),
            new OA\Response(response: 409, description: 'Ключ оформлення вже зайнятий', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(Request $request)
    {
        Gate::authorize('create', Order::class);
        $request->validate(['customer_id' => ['prohibited'], 'total' => ['prohibited'], 'status' => ['prohibited']]);
        // Keep stock reservation, price snapshots and idempotency identical to web checkout.
        $result = app(OrderController::class)->store($request);
        $order = Order::with(['customer', 'items.variant.product'])->findOrFail($result->getData(true)['data']['id']);

        return OrderResource::make($order)->response()->setStatusCode($result->getStatusCode());
    }

    #[OA\Get(
        path: '/orders/{order}',
        summary: 'Перегляд запису',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return OrderResource::make($order->load(['customer', 'items.variant.product']));
    }

    #[OA\Put(
        path: '/orders/{order}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/orders/{order}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(Request $request, Order $order)
    {
        Gate::authorize('update', $order);
        $data = $request->validate([
            'recipient_name' => ['sometimes', 'required', 'string', 'max:255'],
            'recipient_phone' => ['sometimes', 'required', 'string', 'max:30'],
            'delivery_address' => ['sometimes', 'required', 'string', 'max:1000'],
            'status' => ['sometimes', 'required', Rule::in(['new', 'confirmed', 'shipped', 'completed', 'cancelled'])],
            'tracking_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_id' => ['prohibited'],
            'total' => ['prohibited'],
            'checkout_key' => ['prohibited'],
        ]);
        DB::transaction(function () use ($request, $order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (in_array($order->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['status' => 'Завершене або скасоване замовлення не редагується.']);
            }
            if (isset($data['status']) && $order->status !== $data['status']) {
                app(OrderController::class)->updateStatus($request, (string) $order->id);
            }
            $order->update(collect($data)->except('status')->all());
        });

        return OrderResource::make($order->refresh()->load(['customer', 'items.variant.product']));
    }

    #[OA\Delete(
        path: '/orders/{order}',
        summary: 'Видалити або архівувати запис',
        tags: ['Order'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Порушення правил цілісності або стану запису', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(Order $order)
    {
        Gate::authorize('delete', $order);
        DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Видалення можливе лише після скасування замовлення та повернення залишків.']);
            }
            $order->delete();
        });

        return response()->noContent();
    }
}
