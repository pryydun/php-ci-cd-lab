<?php

namespace App\Http\Controllers\Web;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CustomerViewController extends WebController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Customer::class);
        $query = Customer::with(['cart', 'orders']);

        $items = $query->latest('id')->paginate(10)->withQueryString();

        return view('customers.index', compact('items'));
    }

    public function show(Request $request, Customer $record)
    {
        Gate::authorize('view', $record);
        $record->load(['cart', 'orders']);

        return view('customers.show', compact('record'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Customer::class);

        return view('customers.create', ['record' => new Customer, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Customer::class);
        $data = $request->validate($this->rules());
        Customer::create($data);

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Customer $record)
    {
        Gate::authorize('update', $record);

        return view('customers.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(Request $request, Customer $record)
    {
        Gate::authorize('update', $record);
        $data = $request->validate($this->rules($record));
        if (empty($data['password'])) {
            unset($data['password']);
        }
        DB::transaction(function () use ($record, $data) {
            $record->update($data);
            if (isset($data['password']) || ! $record->is_active) {
                $record->revokeApiTokens();
            }
        });

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Customer $record)
    {
        Gate::authorize('delete', $record);
        DB::transaction(function () use ($record) {
            $record->update(['is_active' => false]);
            $record->revokeApiTokens();
        });

        return redirect()->route('ui.customers.index')->with('success', 'Покупця деактивовано; історію збережено.');
    }

    private function rules(?Customer $record = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record?->id)],
            'password' => [$record ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'default_address' => ['nullable', 'string', 'max:1000'],
            'loyalty_code' => ['nullable', 'string', 'max:255', Rule::unique('users', 'loyalty_code')->ignore($record?->id)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function options(): array
    {
        return [];
    }
}
