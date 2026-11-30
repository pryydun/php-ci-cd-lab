<?php

namespace App\Http\Controllers\Web;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerViewController extends WebController
{
    public function index(Request $request)
    {
        $this->admin($request);
        $query = Customer::with(['cart', 'orders']);

        $items = $query->latest('id')->paginate(10)->withQueryString();

        return view('customers.index', compact('items'));
    }

    public function show(Request $request, Customer $record)
    {
        $this->admin($request);
        $record->load(['cart', 'orders']);

        return view('customers.show', compact('record'));
    }

    public function create(Request $request)
    {
        $this->admin($request);

        return view('customers.create', ['record' => new Customer, 'options' => $this->options()]);
    }

    public function store(Request $request)
    {
        $this->admin($request);
        $data = $request->validate($this->rules());
        Customer::create($data);

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно створено.');
    }

    public function edit(Request $request, Customer $record)
    {
        $this->admin($request);

        return view('customers.edit', ['record' => $record, 'options' => $this->options()]);
    }

    public function update(Request $request, Customer $record)
    {
        $this->admin($request);
        $data = $request->validate($this->rules($record));
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $record->update($data);

        return redirect()->route('ui.customers.index')->with('success', 'Запис успішно оновлено.');
    }

    public function destroy(Request $request, Customer $record)
    {
        $this->admin($request);
        $record->update(['is_active' => false]);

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
