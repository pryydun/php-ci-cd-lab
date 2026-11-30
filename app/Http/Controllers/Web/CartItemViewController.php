<?php

namespace App\Http\Controllers\Web;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartItemViewController extends WebController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', CartItem::class);
        $items = CartItem::with(['cart.customer', 'variant.product'])
            ->when($request->user()->role !== 'admin', fn ($q) => $q->whereHas('cart', fn ($c) => $c->where('customer_id', $request->user()->id)))
            ->latest('id')->paginate(10);

        return view('cart-items.index', compact('items'));
    }

    public function show(Request $request, CartItem $record)
    {
        Gate::authorize('view', $record);
        $record->load(['cart.customer', 'variant.product']);

        return view('cart-items.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', CartItem::class);

        return $this->form($request, new CartItem, 'create');
    }

    public function edit(Request $request, CartItem $record)
    {
        Gate::authorize('update', $record);

        return $this->form($request, $record, 'edit');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', CartItem::class);
        $this->save($request, new CartItem);

        return redirect()->route('ui.cart-items.index')->with('success', 'Позицію кошика створено.');
    }

    public function update(Request $request, CartItem $record)
    {
        Gate::authorize('update', $record);
        $this->save($request, $record);

        return redirect()->route('ui.cart-items.index')->with('success', 'Позицію кошика оновлено.');
    }

    public function destroy(Request $request, CartItem $record)
    {
        Gate::authorize('delete', $record);
        $record->delete();

        return redirect()->route('ui.cart-items.index')->with('success', 'Позицію кошика видалено.');
    }

    private function form(Request $request, CartItem $record, string $mode)
    {
        $carts = Cart::with('customer')->when($request->user()->role !== 'admin', fn ($q) => $q->where('customer_id', $request->user()->id))->get()->mapWithKeys(fn ($c) => [$c->id => '#'.$c->id.' — '.$c->customer?->name]);
        $variants = ProductVariant::with('product')->get()->mapWithKeys(fn ($v) => [$v->id => $v->sku.' — '.$v->product->name]);

        return view('cart-items.'.$mode, compact('record', 'carts', 'variants'));
    }

    private function save(Request $request, CartItem $record): void
    {
        $data = $request->validate([
            'cart_id' => ['required', 'integer', 'exists:carts,id'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,id', Rule::unique('cart_items', 'variant_id')->where('cart_id', $request->input('cart_id'))->ignore($record->id)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        DB::transaction(function () use ($record, $data) {
            $cart = Cart::lockForUpdate()->findOrFail($data['cart_id']);
            Gate::authorize('update', $cart);
            abort_if($record->exists && $record->cart_id !== (int) $data['cart_id'], 403);
            $variant = ProductVariant::with('product')->findOrFail($data['variant_id']);
            if (! $variant->product->is_active || $variant->stock < $data['quantity']) {
                throw ValidationException::withMessages(['quantity' => 'Товар недоступний або недостатній залишок.']);
            }
            $record->fill($data)->save();
        });
    }
}
