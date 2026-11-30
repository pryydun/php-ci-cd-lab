<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderItemResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderItemEditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class OrderItemApiController extends Controller
{
    #[OA\Get(
        path: '/order-items',
        summary: 'Список із пагінацією',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderItemCollection')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(Request $request)
    {
        Gate::authorize('viewAny', OrderItem::class);
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = OrderItem::with(['order', 'variant.product'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->whereHas('order', fn ($order) => $order->where('customer_id', $request->user()->id)));

        return OrderItemResource::collection($query->latest('id')->paginate($data['per_page'] ?? 15)->withQueryString());
    }

    #[OA\Post(
        path: '/order-items',
        summary: 'Створити запис',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderItemInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(Request $request, OrderItemEditor $editor)
    {
        Gate::authorize('create', OrderItem::class);
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['prohibited'],
            'product_label' => ['prohibited'],
        ]);
        $item = DB::transaction(function () use ($data, $editor) {
            // The parent lock also makes selecting the newly inserted line unambiguous.
            $order = Order::lockForUpdate()->findOrFail($data['order_id']);
            Gate::authorize('update', $order);
            $editor->save(null, $data);

            return $order->items()->latest('id')->firstOrFail();
        });

        return OrderItemResource::make($item->load('variant.product'))->response()->setStatusCode(201);
    }

    #[OA\Get(
        path: '/order-items/{orderItem}',
        summary: 'Перегляд запису',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'orderItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(OrderItem $orderItem)
    {
        Gate::authorize('view', $orderItem);

        return OrderItemResource::make($orderItem->load('variant.product'));
    }

    #[OA\Put(
        path: '/order-items/{orderItem}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'orderItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderItemUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/order-items/{orderItem}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'orderItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrderItemUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/OrderItemResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(Request $request, OrderItem $orderItem, OrderItemEditor $editor)
    {
        Gate::authorize('update', $orderItem);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'order_id' => ['prohibited'],
            'variant_id' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'product_label' => ['prohibited'],
        ]);
        $editor->save($orderItem, $data);

        return OrderItemResource::make($orderItem->refresh()->load('variant.product'));
    }

    #[OA\Delete(
        path: '/order-items/{orderItem}',
        summary: 'Видалити або архівувати запис',
        tags: ['OrderItem'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'orderItem', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Порушення правил цілісності або стану запису', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(OrderItem $orderItem, OrderItemEditor $editor)
    {
        Gate::authorize('delete', $orderItem);
        $editor->delete($orderItem);

        return response()->noContent();
    }
}
