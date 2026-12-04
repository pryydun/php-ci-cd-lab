<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Cart\StoreCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartViewController extends WebController
{
    public function __construct(private readonly CartService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cart::class);
        $items = $this->service->query($request->user())->latest('id')->paginate(10)->withQueryString();

        return view('carts.index', compact('items'));
    }

    public function show(Request $request, Cart $record): View
    {
        Gate::authorize('view', $record);
        $record->load(['customer', 'variants.product']);

        return view('carts.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Cart::class);

        return $this->form($request, new Cart(['customer_id' => $request->user()->role === 'customer' ? $request->user()->id : null]), 'create');
    }

    public function edit(Request $request, Cart $record): View
    {
        Gate::authorize('update', $record);

        return $this->form($request, $record, 'edit');
    }

    public function store(StoreCartRequest $request): RedirectResponse
    {
        $this->authorize('create', Cart::class);
        $data = $request->validated();
        $this->authorize('update', new Cart(['customer_id' => (int) $data['customer_id']]));
        $this->service->saveSelection(new Cart, $data);

        return redirect()->route('ui.carts.index')->with('success', 'Запис успішно створено.');
    }

    public function update(UpdateCartRequest $request, Cart $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        abort_unless((int) $data['customer_id'] === $record->customer_id, 403);
        $this->service->saveSelection($record, $data);

        return redirect()->route('ui.carts.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Cart $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.carts.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function form(Request $request, Cart $record, string $mode)
    {
        $record->load('variants');
        $customers = Customer::when(! $request->user()->isAdmin(), fn ($q) => $q->whereKey($request->user()->id))->orderBy('name')->pluck('name', 'id');
        $variants = ProductVariant::with('product')->whereHas('product', fn ($q) => $q->where('is_active', true))->orderBy('sku')->get();

        return view('carts.'.$mode, compact('record', 'customers', 'variants'));
    }
}
