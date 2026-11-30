<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProductApiController extends Controller
{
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
    public function index(Request $request)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:255'], 'color' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'], 'max_price' => ['nullable', 'numeric', 'min:0'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Product::with(['category', 'variants'])->where('is_active', true);
        foreach (['category_id', 'search'] as $field) {
            if ($request->filled($field)) {
                $field === 'search' ? $query->where('name', 'like', '%'.$filters[$field].'%') : $query->where($field, $filters[$field]);
            }
        }
        if ($request->anyFilled(['size', 'color', 'min_price', 'max_price'])) {
            $query->whereHas('variants', function ($q) use ($filters, $request) {
                foreach (['size', 'color'] as $field) {
                    if ($request->filled($field)) {
                        $q->where($field, $filters[$field]);
                    }
                }
                foreach (['min_price' => '>=', 'max_price' => '<='] as $field => $operator) {
                    if ($request->filled($field)) {
                        $q->where('price', $operator, $filters[$field]);
                    }
                }
            });
        }

        return ProductResource::collection($query->latest('id')->paginate($filters['per_page'] ?? 10)->withQueryString());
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
    public function show(Product $product)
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
    public function store(Request $request)
    {
        $this->authorize('create', Product::class);
        $product = new Product($request->validate($this->rules()));
        $product->user_id = $request->user()->id;
        $product->save();
        $product->refresh();

        return (new ProductResource($product->load(['category', 'variants'])))->response()->setStatusCode(201);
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
    public function update(Request $request, Product $product)
    {
        $this->authorize('update', $product);
        $product->update($request->validate($this->rules(true)));

        return new ProductResource($product->load(['category', 'variants']));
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
    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);
        $product->update(['is_active' => false]);

        return response()->noContent();
    }

    private function rules(bool $updating = false): array
    {
        return [
            'name' => [$updating ? 'sometimes' : 'required', 'string', 'min:3', 'max:255'],
            'brand' => [$updating ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
