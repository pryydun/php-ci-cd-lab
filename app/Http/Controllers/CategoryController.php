<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::with('products')
            ->where('is_active', true)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $category = Category::with('products.variants')
            ->where('is_active', true)
            ->findOrFail((int) $id);

        return response()->json([
            'status' => 'success',
            'data' => $category,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->checkAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:categories,slug'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = Category::create($validated);

        return response()->json([
            'status' => 'created',
            'data' => $category,
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->checkAdmin($request);

        $category = Category::findOrFail((int) $id);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($category->id),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category->update($validated);

        return response()->json([
            'status' => 'success',
            'data' => $category,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->checkAdmin($request);

        $category = Category::findOrFail((int) $id);

        $category->update([
            'is_active' => false,
        ]);

        return response()->json([
            'status' => 'archived',
        ]);
    }

    private function checkAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'admin'
                && $request->user()?->is_active,
            403
        );
    }
}
