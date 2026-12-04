<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Http\Requests\EntityRequest;
use App\Models\Customer;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends EntityRequest
{
    protected string $model = Customer::class;

    public function rules(): array
    {
        return [
            'name' => [$this->presence(), 'required', 'string', 'min:3', 'max:255'],
            'email' => [$this->presence(), 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->record())],
            'password' => [$this->record() ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'default_address' => ['nullable', 'string', 'max:1000'],
            'loyalty_code' => ['nullable', 'string', 'max:255', Rule::unique('users', 'loyalty_code')->ignore($this->record())],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['prohibited'],
        ];
    }
}
