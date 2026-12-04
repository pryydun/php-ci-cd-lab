<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\ProductVariant\StoreProductVariantRequest;
use App\Http\Requests\ProductVariant\UpdateProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductVariantService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VariantViewController extends WebController
{
    public function __construct(private readonly ProductVariantService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ProductVariant::class);
        $items = $this->service->query($request->user()?->isAdmin() ?? false)->latest('id')->paginate(10)->withQueryString();

        return view('variants.index', compact('items'));
    }

    public function show(Request $request, ProductVariant $record): View
    {

        Gate::authorize('view', $record);
        $record->load(['product.category']);
        abort_if(! ($request->user()?->isAdmin() ?? false) && ! $record->product->is_active, 404);

        return view('variants.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ProductVariant::class);

        return view('variants.create', ['record' => new ProductVariant, 'options' => $this->options()]);
    }

    public function store(StoreProductVariantRequest $request): RedirectResponse
    {
        $this->authorize('create', ProductVariant::class);
        $data = $request->validated();
        $this->authorize('update', Product::findOrFail($data['product_id']));
        $this->service->create($data);

        return redirect()->route('ui.variants.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, ProductVariant $record): View
    {
        Gate::authorize('update', $record);

        return view('variants.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(UpdateProductVariantRequest $request, ProductVariant $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        abort_if(isset($data['product_id']) && (int) $data['product_id'] !== $record->product_id, 403);
        $this->service->update($record, $data);

        return redirect()->route('ui.variants.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, ProductVariant $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.variants.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function options(): array
    {
        return ['product_id' => Product::when(auth()->user()?->role !== 'superadmin', fn ($builder) => $builder->where(fn ($query) => $query->where('user_id', auth()->id())->orWhereNull('user_id')))->orderBy('name')->pluck('name', 'id')];
    }
}
