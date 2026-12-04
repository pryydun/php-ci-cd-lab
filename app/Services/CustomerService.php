<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function query(): Builder
    {
        return Customer::with('cart')->withCount('orders');
    }

    public function create(array $data): Customer
    {
        return DB::transaction(fn () => Customer::create($data + ['registered_at' => now(), 'is_active' => true])->refresh());
    }

    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data): Customer {
            if (empty($data['password'])) {
                unset($data['password']);
            }
            $customer->update($data);
            if (isset($data['password']) || ! $customer->is_active) {
                $customer->revokeApiTokens();
            }

            return $customer->refresh();
        });
    }

    public function delete(Customer $customer): void
    {
        $this->update($customer, ['is_active' => false]);
    }
}
