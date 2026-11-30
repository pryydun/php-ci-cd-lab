<?php

namespace App\Http\Controllers\Web;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CatalogController extends WebController
{
    public function index(Request $request)
    {

        Gate::authorize('viewAny', Product::class);
        $query = Product::with(['category', 'variants']);
        if ($request->user()?->role !== 'admin') {
            $query->where('is_active', true);
        }

        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'size' => ['nullable', 'string', 'max:255'], 'color' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0'], 'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);
        if ($request->filled('category_id')) {
            $query->where('category_id', $filters['category_id']);
        }
        if ($request->anyFilled(['size', 'color', 'min_price', 'max_price'])) {
            $query->whereHas('variants', function ($q) use ($request, $filters) {
                foreach (['size', 'color'] as $field) {
                    if ($request->filled($field)) {
                        $q->where($field, $filters[$field]);
                    }
                }
                if ($request->filled('min_price')) {
                    $q->where('price', '>=', $filters['min_price']);
                }
                if ($request->filled('max_price')) {
                    $q->where('price', '<=', $filters['max_price']);
                }
            });
        }

        $items = $query->latest('id')->paginate(10)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return view('catalog.index', compact('items', 'categories'));
    }

    public function show(Request $request, Product $record)
    {

        Gate::authorize('view', $record);
        $record->load(['category', 'variants']);
        abort_if($request->user()?->role !== 'admin' && ! $record->is_active, 404);

        return view('catalog.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Product::class);

        return view('catalog.create', ['record' => new Product, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Product::class);
        $data = $request->validate($this->rules());
        Product::create($data);

        return redirect()->route('catalog.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Product $record)
    {
        Gate::authorize('update', $record);

        return view('catalog.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(Request $request, Product $record)
    {
        Gate::authorize('update', $record);
        $data = $request->validate($this->rules($record));

        $record->update($data);

        return redirect()->route('catalog.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Product $record)
    {
        Gate::authorize('delete', $record);
        $record->update(['is_active' => false]);

        return redirect()->route('catalog.index')->with('success', 'Запис архівовано.');
    }

    private function rules(?Product $record = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'brand' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function options(): array
    {
        return ['category_id' => Category::orderBy('name')->pluck('name', 'id')];
    }
}
