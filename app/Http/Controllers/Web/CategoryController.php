<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $service) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Category::class);

        return response()->json(['status' => 'success', 'data' => $this->service->query()->get()]);
    }

    public function show(Category $category): JsonResponse
    {
        abort_unless($category->is_active, 404);
        $this->authorize('view', $category);

        return response()->json(['status' => 'success', 'data' => $category->load(['products' => fn ($q) => $q->where('is_active', true)->with('variants')])]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $this->authorize('create', Category::class);
        $data = $request->validated();
        $category = $this->service->create($data, $request->user());

        return response()->json(['status' => 'created', 'data' => $category], 201);
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $this->authorize('update', $category);
        $data = $request->validated();

        return response()->json(['status' => 'success', 'data' => $this->service->update($category, $data)]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorize('delete', $category);
        $this->service->delete($category);

        return response()->json(['status' => 'archived']);
    }
}
