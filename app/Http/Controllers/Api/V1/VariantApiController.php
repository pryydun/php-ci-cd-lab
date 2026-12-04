<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Requests\ProductVariant\StoreProductVariantRequest;
use App\Http\Requests\ProductVariant\UpdateProductVariantRequest;
use App\Http\Resources\VariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductVariantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class VariantApiController extends Controller
{
    public function __construct(private readonly ProductVariantService $service) {}

    #[OA\Get(
        path: '/variants',
        summary: 'Список із пагінацією',
        tags: ['Variant'],
        parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/VariantCollection')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function index(PaginationRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ProductVariant::class);

        return VariantResource::collection($this->service->query()->latest('id')->paginate($request->validated('per_page', 15))->withQueryString());
    }

    #[OA\Get(
        path: '/variants/{variant}',
        summary: 'Перегляд запису',
        tags: ['Variant'],
        parameters: [new OA\Parameter(name: 'variant', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/VariantResponse')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function show(ProductVariant $variant): VariantResource
    {
        $variant->load('product.category');
        abort_unless($variant->product->is_active, 404);
        $this->authorize('view', $variant);

        return new VariantResource($variant);
    }

    #[OA\Post(
        path: '/variants',
        summary: 'Створити запис',
        tags: ['Variant'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/VariantInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/VariantResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function store(StoreProductVariantRequest $request): JsonResponse
    {
        $this->authorize('create', ProductVariant::class);
        $data = $request->validated();
        $this->authorize('update', Product::findOrFail($data['product_id']));
        $variant = $this->service->create($data);

        return VariantResource::make($variant->load('product.category'))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/variants/{variant}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Variant'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'variant', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/VariantUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/VariantResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    #[OA\Patch(
        path: '/variants/{variant}',
        summary: 'Оновити запис (можна передати частину полів)',
        tags: ['Variant'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'variant', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/VariantUpdate')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/VariantResponse')),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function update(UpdateProductVariantRequest $request, ProductVariant $variant): VariantResource
    {
        $this->authorize('update', $variant);
        $data = $request->validated();
        abort_if(isset($data['product_id']) && (int) $data['product_id'] !== $variant->product_id, 403);
        $variant = $this->service->update($variant, $data);

        return VariantResource::make($variant->load('product.category'));
    }

    #[OA\Delete(
        path: '/variants/{variant}',
        summary: 'Видалити або архівувати запис',
        tags: ['Variant'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'variant', in: 'path', required: true, schema: new OA\Schema(type: 'integer', minimum: 1))],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 404, description: 'Запис не знайдено', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 422, description: 'Порушення правил цілісності або стану запису', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function destroy(ProductVariant $variant): Response
    {
        $this->authorize('delete', $variant);
        $this->service->delete($variant);

        return response()->noContent();
    }
}
