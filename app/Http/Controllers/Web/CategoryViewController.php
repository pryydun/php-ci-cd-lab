<?php

namespace App\Http\Controllers\Web;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryViewController extends WebController
{
    public function index(Request $request)
    {

        $query = Category::with(['products']);
        if ($request->user()?->role !== 'admin') {
            $query->where('is_active', true);
        }

        $items = $query->latest('id')->paginate(10)->withQueryString();

        return view('categories.index', compact('items'));
    }

    public function show(Request $request, Category $record)
    {

        $record->load(['products']);
        abort_if($request->user()?->role !== 'admin' && ! $record->is_active, 404);

        return view('categories.show', compact('record'));
    }

    public function create(Request $request)
    {
        $this->admin($request);

        return view('categories.create', ['record' => new Category, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        $this->admin($request);
        $data = $request->validate($this->rules());
        Category::create($data);

        return redirect()->route('ui.categories.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Category $record)
    {
        $this->admin($request);

        return view('categories.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(Request $request, Category $record)
    {
        $this->admin($request);
        $data = $request->validate($this->rules($record));

        $record->update($data);

        return redirect()->route('ui.categories.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Category $record)
    {
        $this->admin($request);
        $record->update(['is_active' => false]);

        return redirect()->route('ui.categories.index')->with('success', 'Запис архівовано.');
    }

    private function rules(?Category $record = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:255', Rule::unique('categories', 'slug')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function options(): array
    {
        return [];
    }
}
