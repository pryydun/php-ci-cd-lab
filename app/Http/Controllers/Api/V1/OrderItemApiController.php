<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderItem\StoreOrderItemRequest;
use App\Http\Requests\OrderItem\UpdateOrderItemRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\OrderItemResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class OrderItemApiController extends Controller
{
    public function __construct(private readonly OrderItemService $service) {}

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
    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', OrderItem::class);

        return OrderItemResource::collection($this->service->query($request->user())->latest('id')->paginate($request->validated('per_page', 15))->withQueryString());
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
    public function store(StoreOrderItemRequest $request): JsonResponse
    {
        $this->authorize('create', OrderItem::class);
        $data = $request->validated();
        $this->authorize('update', Order::findOrFail($data['order_id']));
        $orderItem = $this->service->save(null, $data);

        return OrderItemResource::make($orderItem->load('variant.product'))->response()->setStatusCode(201);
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
    public function show(OrderItem $orderItem): OrderItemResource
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
    public function update(UpdateOrderItemRequest $request, OrderItem $orderItem): OrderItemResource
    {
        $this->authorize('update', $orderItem);
        $data = $request->validated();
        $orderItem = $this->service->save($orderItem, $data);

        return OrderItemResource::make($orderItem->load('variant.product'));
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
    public function destroy(OrderItem $orderItem): Response
    {
        $this->authorize('delete', $orderItem);
        $this->service->delete($orderItem);

        return response()->noContent();
    }
}
