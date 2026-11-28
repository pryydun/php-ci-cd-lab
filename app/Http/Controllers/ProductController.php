<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    // Отримання каталогу товарів із фільтрацією
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'size' => ['nullable', 'string'],
            'color' => ['nullable', 'string'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $query = Product::query()
            ->with(['category', 'variants'])
            ->where('is_active', true);

        if (isset($filters['category_id'])) {
            $query->where(
                'category_id',
                $filters['category_id']
            );
        }

        $variantFilters = function ($variant) use ($filters) {
            if (isset($filters['size'])) {
                $variant->where('size', $filters['size']);
            }

            if (isset($filters['color'])) {
                $variant->where('color', $filters['color']);
            }

            if (isset($filters['min_price'])) {
                $variant->where(
                    'price',
                    '>=',
                    $filters['min_price']
                );
            }

            if (isset($filters['max_price'])) {
                $variant->where(
                    'price',
                    '<=',
                    $filters['max_price']
                );
            }
        };

        if (isset($filters['size'])
            || isset($filters['color'])
            || isset($filters['min_price'])
            || isset($filters['max_price'])) {
            $query->whereHas('variants', $variantFilters);
            $query->with(['variants' => $variantFilters]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ]);
    }

    // Отримання товару за ідентифікатором
    public function show(string $id): JsonResponse
    {
        $product = Product::with([
            'category',
            'variants',
        ])->where('is_active', true)->find((int) $id);

        if ($product === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Товар не знайдено',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $product,
        ]);
    }

    // Створення товару та його варіантів
    public function store(Request $request): JsonResponse
    {
        $this->checkAdmin($request);

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'description' => ['required', 'string'],
            'brand' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'price' => [
                'required_without:variants',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'variants' => ['required_without:price', 'array', 'min:1'],
            'variants.*' => ['required', 'array:sku,size,color,price,stock'],
            'variants.*.sku' => [
                'required',
                'string',
                'max:255',
                'distinct',
                'unique:product_variants,sku',
            ],
            'variants.*.size' => ['required', 'string', 'max:255'],
            'variants.*.color' => ['required', 'string', 'max:255'],
            'variants.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'variants.*.stock' => ['required', 'integer', 'min:0'],
        ]);

        $product = DB::transaction(function () use ($validated) {
            $product = Product::create(
                Arr::only($validated, [
                    'category_id',
                    'name',
                    'description',
                    'brand',
                    'is_active',
                ])
            );

            $variants = $validated['variants'] ?? [
                [
                    'sku' => 'SKU-'.Str::uuid(),
                    'size' => 'One size',
                    'color' => 'Unspecified',
                    'price' => $validated['price'],
                    'stock' => 0,
                ],
            ];

            $product->variants()->createMany($variants);

            return $product;
        });

        return response()->json([
            'status' => 'created',
            'data' => $product->load([
                'category',
                'variants',
            ]),
        ], 201);
    }

    // Оновлення інформації про товар
    public function update(
        Request $request,
        string $id
    ): JsonResponse {
        $this->checkAdmin($request);

        $product = Product::findOrFail((int) $id);

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'min:2', 'max:255'],
            'description' => ['sometimes', 'string'],
            'brand' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product->update($validated);

        return response()->json([
            'status' => 'success',
            'data' => $product->load([
                'category',
                'variants',
            ]),
        ]);
    }

    // Архівування товару
    public function destroy(
        Request $request,
        string $id
    ): JsonResponse {
        $this->checkAdmin($request);

        $product = Product::findOrFail((int) $id);

        $product->update([
            'is_active' => false,
        ]);

        return response()->json([
            'status' => 'archived',
        ]);
    }

    // Перевірка прав адміністратора
    private function checkAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'admin'
                && $request->user()?->is_active,
            403
        );
    }
}
