<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\CartItem\StoreCartItemRequest;
use App\Http\Requests\CartItem\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartItemService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartItemViewController extends WebController
{
    public function __construct(private readonly CartItemService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', CartItem::class);
        $items = $this->service->query($request->user())->latest('id')->paginate(10)->withQueryString();

        return view('cart-items.index', compact('items'));
    }

    public function show(Request $request, CartItem $record): View
    {
        Gate::authorize('view', $record);
        $record->load(['cart.customer', 'variant.product']);

        return view('cart-items.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CartItem::class);

        return $this->form($request, new CartItem, 'create');
    }

    public function edit(Request $request, CartItem $record): View
    {
        Gate::authorize('update', $record);

        return $this->form($request, $record, 'edit');
    }

    public function store(StoreCartItemRequest $request): RedirectResponse
    {
        $this->authorize('create', CartItem::class);
        $data = $request->validated();
        $this->authorize('update', Cart::findOrFail($data['cart_id']));
        $this->service->save(null, $data);

        return redirect()->route('ui.cart-items.index')->with('success', 'Запис успішно створено.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->authorize('update', Cart::findOrFail($data['cart_id']));
        abort_unless((int) $data['cart_id'] === $record->cart_id, 403);
        $this->service->save($record, $data);

        return redirect()->route('ui.cart-items.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, CartItem $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.cart-items.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function form(Request $request, CartItem $record, string $mode)
    {
        $carts = Cart::with('customer')->when(! $request->user()->isAdmin(), fn ($q) => $q->where('customer_id', $request->user()->id))->get()->mapWithKeys(fn ($c) => [$c->id => '#'.$c->id.' — '.$c->customer?->name]);
        $variants = ProductVariant::with('product')->get()->mapWithKeys(fn ($v) => [$v->id => $v->sku.' — '.$v->product->name]);

        return view('cart-items.'.$mode, compact('record', 'carts', 'variants'));
    }
}
