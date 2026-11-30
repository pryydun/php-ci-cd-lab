<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Category::class);
        $categories = Category::with(['products' => fn ($query) => $query->where('is_active', true)])
            ->where('is_active', true)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $categories,
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $category = Category::with(['products' => fn ($query) => $query->where('is_active', true)->with('variants')])
            ->where('is_active', true)
            ->findOrFail((int) $id);

        Gate::authorize('view', $category);

        return response()->json([
            'status' => 'success',
            'data' => $category,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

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
        $category = Category::findOrFail((int) $id);
        Gate::authorize('update', $category);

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
        $category = Category::findOrFail((int) $id);
        Gate::authorize('delete', $category);

        $category->update([
            'is_active' => false,
        ]);

        return response()->json([
            'status' => 'archived',
        ]);
    }
}
