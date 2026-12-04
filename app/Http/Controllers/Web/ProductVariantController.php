<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductVariant\StoreProductVariantRequest;
use App\Http\Requests\ProductVariant\UpdateProductVariantRequest;
use App\Http\Requests\ProductVariant\UpdateStockRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductVariantService;
use Illuminate\Http\JsonResponse;

class ProductVariantController extends Controller
{
    public function __construct(private readonly ProductVariantService $service) {}

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', ProductVariant::class);

        return response()->json(['status' => 'success', 'data' => $this->service->query()->get()]);
    }

    public function show(ProductVariant $variant): JsonResponse
    {
        abort_unless($variant->product->is_active, 404);
        $this->authorize('view', $variant);

        return response()->json(['status' => 'success', 'data' => $variant->load('product.category')]);
    }

    public function store(StoreProductVariantRequest $request): JsonResponse
    {
        $this->authorize('create', ProductVariant::class);
        $data = $request->validated();
        $this->authorize('update', Product::findOrFail($data['product_id']));
        $variant = $this->service->create($data);

        return response()->json(['status' => 'created', 'data' => $variant], 201);
    }

    public function update(UpdateProductVariantRequest $request, ProductVariant $variant): JsonResponse
    {
        $this->authorize('update', $variant);
        $data = $request->validated();
        abort_if(isset($data['product_id']) && (int) $data['product_id'] !== $variant->product_id, 403);

        return response()->json(['status' => 'success', 'data' => $this->service->update($variant, $data)]);
    }

    public function updateStock(UpdateStockRequest $request, ProductVariant $variant): JsonResponse
    {
        $this->authorize('update', $variant);

        return response()->json(['status' => 'success', 'data' => $this->service->update($variant, $request->validated())]);
    }
}
