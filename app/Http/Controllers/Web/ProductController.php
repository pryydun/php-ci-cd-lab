<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\FilterProductRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $service) {}

    public static function missing(): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Товар не знайдено'], 404);
    }

    // Отримання каталогу товарів із фільтрацією
    public function index(FilterProductRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        return response()->json(['status' => 'success', 'data' => $this->service->query($request->validated(), false, true)->get()]);
    }

    // Отримання товару за ідентифікатором
    public function show(Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);
        $this->authorize('view', $product);

        return response()->json(['status' => 'success', 'data' => $product->load(['category', 'variants'])]);
    }

    // Створення товару та його варіантів
    public function store(StoreProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);
        $data = $request->validated();
        $product = $this->service->createProduct($data, $request->user());

        return response()->json(['status' => 'created', 'data' => $product], 201);
    }

    // Оновлення інформації про товар
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $data = $request->validated();

        return response()->json(['status' => 'success', 'data' => $this->service->updateProduct($product, $data)]);
    }

    // Архівування товару
    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        $this->service->deleteProduct($product);

        return response()->json(['status' => 'archived']);
    }
}
