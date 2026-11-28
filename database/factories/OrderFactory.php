<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'status' => 'new',
            'recipient_name' => fake()->name(),
            'recipient_phone' => fake()->phoneNumber(),
            'delivery_address' => fake()->address(),
            'total' => 0,
            'checkout_key' => fake()->unique()->uuid(),
            'tracking_number' => null,
        ];
    }
}
