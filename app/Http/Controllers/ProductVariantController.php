<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProductVariantController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', ProductVariant::class);
        $variants = ProductVariant::with('product.category')
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $variants,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $variant = ProductVariant::with('product.category')
            ->whereHas('product', function ($query) {
                $query->where('is_active', true);
            })
            ->findOrFail((int) $id);

        Gate::authorize('view', $variant);

        return response()->json([
            'status' => 'success',
            'data' => $variant,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', ProductVariant::class);

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'sku' => ['required', 'string', 'max:255', 'unique:product_variants,sku'],
            'size' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        Gate::authorize('update', Product::findOrFail($validated['product_id']));
        $variant = ProductVariant::create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $variant->load('product'),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $variant = ProductVariant::findOrFail((int) $id);
        Gate::authorize('update', $variant);

        $validated = $request->validate([
            'sku' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('product_variants', 'sku')->ignore($variant->id),
            ],
            'size' => ['sometimes', 'string', 'max:255'],
            'color' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['sometimes', 'integer', 'min:0'],
        ]);

        $variant->update($validated);

        return response()->json([
            'status' => 'success',
            'data' => $variant->load('product'),
        ]);
    }

    public function updateStock(Request $request, string $id): JsonResponse
    {
        $variant = ProductVariant::findOrFail((int) $id);
        Gate::authorize('update', $variant);

        $validated = $request->validate([
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $variant->update([
            'stock' => $validated['stock'],
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $variant,
        ]);
    }
}
