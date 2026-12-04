<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CategoryViewController extends WebController
{
    public function __construct(private readonly CategoryService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);
        $items = $this->service->query($request->user()?->isAdmin() ?? false)->latest('id')->paginate(10)->withQueryString();

        return view('categories.index', compact('items'));
    }

    public function show(Request $request, Category $record): View
    {

        Gate::authorize('view', $record);
        $record->load(['products']);
        abort_if(! ($request->user()?->isAdmin() ?? false) && ! $record->is_active, 404);

        return view('categories.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        return view('categories.create', ['record' => new Category, 'options' => $this->options()]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);
        $data = $request->validated();
        $this->service->create($data, $request->user());

        return redirect()->route('ui.categories.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Category $record): View
    {
        Gate::authorize('update', $record);

        return view('categories.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(UpdateCategoryRequest $request, Category $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->service->update($record, $data);

        return redirect()->route('ui.categories.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Category $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.categories.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function options(): array
    {
        return [];
    }
}
