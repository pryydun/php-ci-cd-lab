<?php

namespace App\Http\Controllers\Web;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VariantViewController extends WebController
{
    public function index(Request $request)
    {

        Gate::authorize('viewAny', ProductVariant::class);
        $query = ProductVariant::with(['product.category']);
        if ($request->user()?->role !== 'admin') {
            $query->whereHas('product', fn ($q) => $q->where('is_active', true));
        }

        $items = $query->latest('id')->paginate(10)->withQueryString();

        return view('variants.index', compact('items'));
    }

    public function show(Request $request, ProductVariant $record)
    {

        Gate::authorize('view', $record);
        $record->load(['product.category']);
        abort_if($request->user()?->role !== 'admin' && ! $record->product->is_active, 404);

        return view('variants.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', ProductVariant::class);

        return view('variants.create', ['record' => new ProductVariant, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', ProductVariant::class);
        $data = $request->validate($this->rules());
        Gate::authorize('update', Product::findOrFail($data['product_id']));
        ProductVariant::create($data);

        return redirect()->route('ui.variants.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, ProductVariant $record)
    {
        Gate::authorize('update', $record);

        return view('variants.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(Request $request, ProductVariant $record)
    {
        Gate::authorize('update', $record);
        $data = $request->validate($this->rules($record));

        // A SKU cannot be reassigned to a different product through its edit form.
        abort_unless((int) $data['product_id'] === $record->product_id, 403);
        Gate::authorize('update', Product::findOrFail($data['product_id']));

        $record->update($data);

        return redirect()->route('ui.variants.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, ProductVariant $record)
    {
        Gate::authorize('delete', $record);
        if ($record->orderItems()->exists() || $record->cartItems()->exists()) {
            throw ValidationException::withMessages(['record' => 'SKU використовується в кошику або замовленні. Архівуйте товар для збереження історії.']);
        }
        $record->delete();

        return redirect()->route('ui.variants.index')->with('success', 'Запис видалено.');
    }

    private function rules(?ProductVariant $record = null): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'sku' => ['required', 'string', 'max:255', Rule::unique('product_variants', 'sku')->ignore($record?->id)],
            'size' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    private function options(): array
    {
        return ['product_id' => Product::where(fn ($query) => $query->where('user_id', auth()->id())->orWhereNull('user_id'))->orderBy('name')->pluck('name', 'id')];
    }
}
