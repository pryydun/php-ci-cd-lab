<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OrderViewController extends WebController
{
    public function __construct(private readonly OrderService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);
        $items = $this->service->query($request->user())->latest('id')->paginate(10)->withQueryString();

        return view('orders.index', compact('items'));
    }

    public function show(Request $request, Order $record): View
    {
        Gate::authorize('view', $record);
        $record->load(['customer', 'items.variant.product']);

        return view('orders.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Order::class);
        $customers = Customer::where('is_active', true)->when(! $request->user()->isAdmin(), fn ($q) => $q->whereKey($request->user()->id))->orderBy('name')->pluck('name', 'id');
        $customerId = $request->user()->isAdmin() ? $request->input('customer_id') : $request->user()->id;
        if ($customerId) {
            abort_unless($customers->has($customerId), 403);
        }
        $cart = Cart::with(['customer', 'variants.product'])->where('customer_id', $customerId)->first();
        $total = $cart ? $cart->variants->sum(fn ($v) => (int) round((float) $v->price * 100) * $v->pivot->quantity) / 100 : 0;
        $checkoutKey = (string) Str::uuid();

        return view('orders.create', compact('customers', 'customerId', 'cart', 'total', 'checkoutKey'));
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $this->authorize('create', Order::class);
        $data = $request->validated();
        $customer = Customer::findOrFail($data['customer_id']);
        $this->authorize('view', $customer);
        $order = $this->service->checkout($customer, $data);

        return redirect()->route('ui.orders.show', $order)->with('success', 'Замовлення успішно створено.');
    }

    public function edit(Request $request, Order $record): View
    {
        Gate::authorize('update', $record);

        return view('orders.edit', compact('record'));
    }

    public function update(UpdateOrderRequest $request, Order $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->service->update($record, $data);

        return redirect()->route('ui.orders.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Order $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.orders.index')->with('success', 'Запис видалено або архівовано.');
    }
}
