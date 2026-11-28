<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => fake()->randomElement([
                'T-shirt',
                'Jeans',
                'Dress',
                'Hoodie',
                'Jacket',
                'Sweater',
            ]).' '.fake()->word(),
            'description' => fake()->sentence(),
            'brand' => fake()->randomElement([
                'Liwix',
                'Urban Style',
                'Fashion Line',
            ]),
            'is_active' => true,
        ];
    }
}
