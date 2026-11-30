<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class VariantApiController extends Controller
{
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
    public function index()
    {
        return VariantResource::collection(ProductVariant::with('product.category')->whereHas('product', fn ($q) => $q->where('is_active', true))->orderBy('id')->paginate(10));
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
    public function show(ProductVariant $variant)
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
    public function store(Request $request)
    {
        $this->authorize('create', ProductVariant::class);
        $data = $request->validate($this->rules());
        $this->authorize('update', Product::findOrFail($data['product_id']));
        $variant = ProductVariant::create($data);

        return (new VariantResource($variant->load('product')))->response()->setStatusCode(201);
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
    public function update(Request $request, ProductVariant $variant)
    {
        $this->authorize('update', $variant);
        $data = $request->validate($this->rules($variant));
        if (isset($data['product_id'])) {
            $this->authorize('update', Product::findOrFail($data['product_id']));
        }
        $variant->update($data);

        return new VariantResource($variant->load('product'));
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
    public function destroy(ProductVariant $variant)
    {
        $this->authorize('delete', $variant);
        if ($variant->cartItems()->exists() || $variant->orderItems()->exists()) {
            throw ValidationException::withMessages(['variant' => 'SKU використовується; архівуйте товар.']);
        }
        $variant->delete();

        return response()->noContent();
    }

    private function rules(?ProductVariant $variant = null): array
    {
        $required = $variant ? 'sometimes' : 'required';

        return [
            'product_id' => [$required, 'integer', 'exists:products,id'],
            'sku' => [$required, 'string', 'max:255', Rule::unique('product_variants', 'sku')->ignore($variant?->id)],
            'size' => [$required, 'string', 'max:255'], 'color' => [$required, 'string', 'max:255'],
            'price' => [$required, 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => [$required, 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
