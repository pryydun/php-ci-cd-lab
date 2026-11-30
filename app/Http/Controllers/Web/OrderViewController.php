<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\OrderController;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderViewController extends WebController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Order::class);
        $items = Order::with(['customer', 'items.variant.product'])
            ->when($request->user()->role !== 'admin', fn ($q) => $q->where('customer_id', $request->user()->id))
            ->latest('id')->paginate(10);

        return view('orders.index', compact('items'));
    }

    public function show(Request $request, Order $record)
    {
        Gate::authorize('view', $record);
        $record->load(['customer', 'items.variant.product']);

        return view('orders.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Order::class);
        $customers = Customer::where('is_active', true)->when($request->user()->role !== 'admin', fn ($q) => $q->whereKey($request->user()->id))->orderBy('name')->pluck('name', 'id');
        $customerId = $request->user()->role === 'admin' ? $request->input('customer_id') : $request->user()->id;
        if ($customerId) {
            abort_unless($customers->has($customerId), 403);
        }
        $cart = Cart::with(['customer', 'variants.product'])->where('customer_id', $customerId)->first();
        $total = $cart ? $cart->variants->sum(fn ($v) => (int) round((float) $v->price * 100) * $v->pivot->quantity) / 100 : 0;
        $checkoutKey = (string) Str::uuid();

        return view('orders.create', compact('customers', 'customerId', 'cart', 'total', 'checkoutKey'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Order::class);
        $data = $request->validate(['customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true)]]);
        Gate::authorize('view', Customer::findOrFail($data['customer_id']));
        // Reuse the existing transactional checkout, including price and duplicate-request checks.
        $checkoutRequest = clone $request;
        $checkoutRequest->setUserResolver(fn () => Customer::findOrFail($data['customer_id']));
        $result = app(OrderController::class)->store($checkoutRequest)->getData(true);

        return redirect()->route('ui.orders.show', $result['data']['id'])->with('success', 'Замовлення успішно створено.');
    }

    public function edit(Request $request, Order $record)
    {
        Gate::authorize('update', $record);

        return view('orders.edit', compact('record'));
    }

    public function update(Request $request, Order $record)
    {
        Gate::authorize('update', $record);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['new', 'confirmed', 'shipped', 'completed', 'cancelled'])],
            'tracking_number' => ['nullable', 'string', 'max:255'],
        ]);
        DB::transaction(function () use ($request, $record, $data) {
            $record = Order::lockForUpdate()->findOrFail($record->id);
            if (in_array($record->status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['status' => 'Завершене або скасоване замовлення не редагується.']);
            }
            if ($record->status !== $data['status']) {
                app(OrderController::class)->updateStatus($request, (string) $record->id);
            }
            $record->update(collect($data)->except('status')->all());
        });

        return redirect()->route('ui.orders.index')->with('success', 'Замовлення успішно оновлено.');
    }

    public function destroy(Request $request, Order $record)
    {
        Gate::authorize('delete', $record);
        DB::transaction(function () use ($record) {
            $record = Order::lockForUpdate()->findOrFail($record->id);
            if ($record->status !== 'cancelled') {
                throw ValidationException::withMessages(['record' => 'Видалення можливе лише після скасування замовлення та повернення залишків.']);
            }
            $record->delete();
        });

        return redirect()->route('ui.orders.index')->with('success', 'Скасоване замовлення видалено.');
    }
}
