<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Product\FilterProductRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CatalogController extends WebController
{
    public function __construct(private readonly ProductService $service) {}

    public function index(FilterProductRequest $request): View
    {
        $this->authorize('viewAny', Product::class);
        $items = $this->service->getPaginatedList($request->validated(), $request->user()?->isAdmin() ?? false)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return view('catalog.index', compact('items', 'categories'));
    }

    public function show(Request $request, Product $record): View
    {

        Gate::authorize('view', $record);
        $record->load(['category', 'variants']);
        abort_if(! ($request->user()?->isAdmin() ?? false) && ! $record->is_active, 404);

        return view('catalog.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Product::class);

        return view('catalog.create', ['record' => new Product, 'options' => $this->options()]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);
        $data = $request->validated();
        $this->service->createProduct($data, $request->user());

        return redirect()->route('catalog.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Product $record): View
    {
        Gate::authorize('update', $record);

        return view('catalog.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(UpdateProductRequest $request, Product $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->service->updateProduct($record, $data);

        return redirect()->route('catalog.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Product $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->deleteProduct($record);

        return redirect()->route('catalog.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function options(): array
    {
        return ['category_id' => Category::orderBy('name')->pluck('name', 'id')];
    }
}
