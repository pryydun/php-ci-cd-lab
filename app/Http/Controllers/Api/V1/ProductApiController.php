<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\FilterProductRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class ProductApiController extends Controller
{
    public function __construct(private readonly ProductService $service) {}

    #[OA\Get(
        path: '/products',
        summary: 'Список із пагінацією',
        tags: ['Product'],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100)), new OA\Parameter(name: 'category_id', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'size', in: 'query', schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'color', in: 'query', schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'min_price', in: 'query', schema: new OA\Schema(type: 'number')), new OA\Parameter(name: 'max_price', in: 'query', schema: new OA\Schema(type: 'number'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/ProductCollection')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(FilterProductRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Product::class);

        return ProductResource::collection($this->service->getPaginatedList($request->validated())->withQueryString());
    }

    #[OA\Get(
        path: '/products/{product}',
        summary: 'Перегляд запису',
        tags: ['Product'],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/ProductResponse')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(Product $product): ProductResource
    {
        abort_unless($product->is_active, 404);
        $this->authorize('view', $product);

        return new ProductResource($product->load(['category', 'variants']));
    }

    #[OA\Post(
        path: '/products',
        summary: 'Створити запис',
        tags: ['Product'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/ProductResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $data = $request->validated();
        $product = $this->service->createProduct($data, $request->user());

        return ProductResource::make($product->load(['category', 'variants']))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/products/{product}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Product'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/ProductResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/products/{product}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Product'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ProductUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/ProductResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $this->authorize('update', $product);
        $data = $request->validated();
        $product = $this->service->updateProduct($product, $data);

        return ProductResource::make($product->load(['category', 'variants']));
    }

    #[OA\Delete(
        path: '/products/{product}',
        summary: 'Видалити або архівувати запис',
        tags: ['Product'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(Product $product): Response
    {
        $this->authorize('delete', $product);
        $this->service->deleteProduct($product);

        return response()->noContent();
    }
}
