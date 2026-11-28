<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => fake()->unique()->bothify('SKU-####-????'),
            'size' => fake()->randomElement([
                'XS', 'S', 'M', 'L', 'XL',
            ]),
            'color' => fake()->randomElement([
                'White',
                'Black',
                'Blue',
                'Red',
                'Beige',
            ]),
            'price' => fake()->randomFloat(2, 300, 3000),
            'stock' => fake()->numberBetween(10, 100),
        ];
    }
}
