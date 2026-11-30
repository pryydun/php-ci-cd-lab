<?php

namespace App\Http\Controllers\Web;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\OrderItemEditor;
use Illuminate\Http\Request;

class OrderItemViewController extends WebController
{
    public function index(Request $request)
    {
        $this->owner($request, $request->user()->id);
        $items = OrderItem::with(['order.customer', 'variant.product'])
            ->when($request->user()->role !== 'admin', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('customer_id', $request->user()->id)))
            ->latest('id')->paginate(10);

        return view('order-items.index', compact('items'));
    }

    public function show(Request $request, OrderItem $record)
    {
        $this->owner($request, $record->order->customer_id);
        $record->load(['order.customer', 'variant.product']);

        return view('order-items.show', compact('record'));
    }

    public function create(Request $request)
    {
        $this->admin($request);
        $record = new OrderItem;
        $orders = Order::with('customer')->where('status', 'new')->get()->mapWithKeys(fn ($o) => [$o->id => '#'.$o->id.' — '.$o->customer?->name]);
        $variants = ProductVariant::with('product')->get()->mapWithKeys(fn ($v) => [$v->id => $v->sku.' — '.$v->product->name]);

        return view('order-items.create', compact('record', 'orders', 'variants'));
    }

    public function store(Request $request, OrderItemEditor $editor)
    {
        $this->admin($request);
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $editor->save(null, $data);

        return redirect()->route('ui.order-items.index')->with('success', 'Позицію замовлення створено; суму й залишок перераховано.');
    }

    public function edit(Request $request, OrderItem $record)
    {
        $this->admin($request);

        return view('order-items.edit', compact('record'));
    }

    public function update(Request $request, OrderItem $record, OrderItemEditor $editor)
    {
        $this->admin($request);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100000']]);
        $editor->save($record, $data);

        return redirect()->route('ui.order-items.index')->with('success', 'Позицію замовлення оновлено; суму й залишок перераховано.');
    }

    public function destroy(Request $request, OrderItem $record, OrderItemEditor $editor)
    {
        $this->admin($request);
        $editor->delete($record);

        return redirect()->route('ui.order-items.index')->with('success', 'Позицію замовлення видалено; залишок повернуто.');
    }
}
