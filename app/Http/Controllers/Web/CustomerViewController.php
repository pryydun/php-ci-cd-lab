<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerViewController extends WebController
{
    public function __construct(private readonly CustomerService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);
        $items = $this->service->query()->latest('id')->paginate(10)->withQueryString();

        return view('customers.index', compact('items'));
    }

    public function show(Request $request, Customer $record): View
    {
        Gate::authorize('view', $record);
        $record->load(['cart', 'orders']);

        return view('customers.show', compact('record'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.create', ['record' => new Customer, 'options' => $this->options()]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);
        $data = $request->validated();
        $this->service->create($data);

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Customer $record): View
    {
        Gate::authorize('update', $record);

        return view('customers.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(UpdateCustomerRequest $request, Customer $record): RedirectResponse
    {
        $this->authorize('update', $record);
        $data = $request->validated();
        $this->service->update($record, $data);

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Customer $record): RedirectResponse
    {
        $this->authorize('delete', $record);
        $this->service->delete($record);

        return redirect()->route('ui.customers.index')->with('success', 'Запис видалено або архівовано.');
    }

    private function options(): array
    {
        return [];
    }
}
