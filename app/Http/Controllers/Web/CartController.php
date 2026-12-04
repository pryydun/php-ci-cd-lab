<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\SyncCartRequest;
use App\Models\Cart;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartController extends Controller
{
    public function __construct(private readonly CartService $service) {}

    public function index(Request $request): JsonResponse
    {
        $cart = $this->customer($request)->cart()->with('variants.product')->first();

        return response()->json($this->service->summary($cart));
    }

    public function store(SyncCartRequest $request): JsonResponse
    {
        $customer = $this->customer($request);
        $cart = $this->service->syncForCustomer($customer, $request->validated('items'), true);
        $status = $cart->wasRecentlyCreated ? 201 : 200;

        return response()->json($this->service->summary($cart, $status), $status);
    }

    public function update(SyncCartRequest $request): JsonResponse
    {
        $customer = $this->customer($request);
        $cart = $this->service->syncForCustomer($customer, $request->validated('items'), false);
        $status = $cart->wasRecentlyCreated ? 201 : 200;

        return response()->json($this->service->summary($cart, $status), $status);
    }

    private function customer(Request $request): User
    {
        $user = $request->user();
        Gate::forUser($user)->authorize('viewAny', Cart::class);
        abort_unless($user instanceof User && $user->role === 'customer', 403);

        return $user;
    }
}
