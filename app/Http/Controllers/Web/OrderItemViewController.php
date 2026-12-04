<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\OrderItem\StoreOrderItemRequest;
use App\Http\Requests\OrderItem\UpdateOrderItemRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\OrderItemService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderItemViewController extends WebController
{
    public function __construct(private readonly OrderItemService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OrderItem::class);
        $items = $this->service->query($request->user())->latest('id')->paginate(10)->withQueryString();

        return view('order-items.index', compact('items'));
    }

    public function show(Request $request, OrderItem $record): View
    {
        Gate::authorize('view', $record);
        $record->load(['order.customer', 'variant.product']);

        return view('order-items.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', OrderItem::class);
        $record = new OrderItem;
        $orders = Order::with('customer')->where('status', 'new')->get()->mapWithKeys(fn ($o) => [$o->id => '#'.$o->id.' — '.$o->customer?->name]);
        $variants = ProductVariant::with('product')->get()->mapWithKeys(fn ($v) => [$v->id => $v->sku.' — '.$v->product->name]);

        return view('order-items.create', compact('record', 'orders', 'variants'));
    }

    public function store(StoreOrderItemRequest $request): RedirectResponse
    {
        $this->authorize('create', OrderItem::class);
        $data = $request->validated();
        $this->authorize('update', Order::findOrFail($data['order_id']));
        $this->service->save(null, $data);

        return redirect()->route('ui.order-items.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, OrderItem $record): View
    {
        Gate::authorize('update', $record);

        return view('order-items.edit', compact('record'));
    }

    public function update(UpdateOrderItemRequest $request, OrderItem $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->service->save($record, $data);

        return redirect()->route('ui.order-items.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, OrderItem $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.order-items.index')->with('success', 'Запис видалено або архівовано.');
    }
}
