<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        return response()->json(['status' => 'success', 'data' => $this->service->query($request->user())->latest('id')->get()]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return response()->json(['status' => 'success', 'data' => $order->load('items.variant.product')]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $this->authorize('create', Order::class);
        abort_unless($request->user()->role === 'customer', 403);
        $order = $this->service->checkout($request->user(), $request->validated());

        return response()->json(['status' => $order->wasRecentlyCreated ? 'created' : 'success', 'data' => $order->load('items.variant.product')], $order->wasRecentlyCreated ? 201 : 200);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);

        return response()->json(['status' => 'success', 'data' => $this->service->updateStatus($order, $request->validated())->load('items.variant.product')]);
    }
}
