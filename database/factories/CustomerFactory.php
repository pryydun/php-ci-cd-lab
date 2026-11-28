<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'TestPassword123',
            'role' => 'customer',
            'phone' => fake()->phoneNumber(),
            'default_address' => fake()->address(),
            'loyalty_code' => fake()->unique()->bothify('CL-####??'),
            'registered_at' => now(),
            'is_active' => true,
        ];
    }
}
