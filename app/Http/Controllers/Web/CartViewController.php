<?php

namespace App\Http\Controllers\Web;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartViewController extends WebController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Cart::class);
        $items = Cart::with(['customer', 'variants.product'])
            ->when($request->user()->role !== 'admin', fn ($q) => $q->where('customer_id', $request->user()->id))
            ->latest('id')->paginate(10);

        return view('carts.index', compact('items'));
    }

    public function show(Request $request, Cart $record)
    {
        Gate::authorize('view', $record);
        $record->load(['customer', 'variants.product']);

        return view('carts.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Cart::class);

        return $this->form($request, new Cart(['customer_id' => $request->user()->role === 'customer' ? $request->user()->id : null]), 'create');
    }

    public function edit(Request $request, Cart $record)
    {
        Gate::authorize('update', $record);

        return $this->form($request, $record, 'edit');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Cart::class);
        $this->save($request, new Cart);

        return redirect()->route('ui.carts.index')->with('success', 'Кошик успішно створено.');
    }

    public function update(Request $request, Cart $record)
    {
        Gate::authorize('update', $record);
        $this->save($request, $record);

        return redirect()->route('ui.carts.index')->with('success', 'Кошик успішно оновлено.');
    }

    public function destroy(Request $request, Cart $record)
    {
        Gate::authorize('delete', $record);
        $record->delete();

        return redirect()->route('ui.carts.index')->with('success', 'Кошик і його позиції видалено.');
    }

    private function form(Request $request, Cart $record, string $mode)
    {
        $record->load('variants');
        $customers = Customer::when($request->user()->role !== 'admin', fn ($q) => $q->whereKey($request->user()->id))->orderBy('name')->pluck('name', 'id');
        $variants = ProductVariant::with('product')->whereHas('product', fn ($q) => $q->where('is_active', true))->orderBy('sku')->get();

        return view('carts.'.$mode, compact('record', 'customers', 'variants'));
    }

    private function save(Request $request, Cart $record): void
    {
        // A marker distinguishes an intentionally empty checkbox set from the first page load.
        $request->merge(['variants' => $request->input('variants', [])]);
        $data = $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')->where('is_active', true), Rule::unique('carts', 'customer_id')->ignore($record->id)],
            'variants' => ['present', 'array'],
            'variants.*' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'quantities' => ['required', 'array'],
        ]);
        Gate::authorize('update', new Cart(['customer_id' => (int) $data['customer_id']]));
        abort_if($record->exists && $record->customer_id !== (int) $data['customer_id'], 403);
        DB::transaction(function () use ($record, $data, $request) {
            if ($record->exists) {
                Cart::whereKey($record->id)->lockForUpdate()->firstOrFail();
            }
            $pivot = [];
            foreach ($data['variants'] as $id) {
                $validated = $request->validate(["quantities.$id" => ['required', 'integer', 'min:1', 'max:100000']]);
                $quantity = (int) $validated['quantities'][$id];
                $variant = ProductVariant::with('product')->findOrFail($id);
                if (! $variant->product->is_active || $variant->stock < $quantity) {
                    throw ValidationException::withMessages(["quantities.$id" => 'Товар недоступний або недостатній залишок.']);
                }
                $pivot[$id] = ['quantity' => $quantity];
            }
            $record->fill(['customer_id' => $data['customer_id'], 'currency' => 'UAH'])->save();
            $record->variants()->sync($pivot);
        });
    }
}
