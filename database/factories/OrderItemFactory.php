<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'variant_id' => ProductVariant::factory(),
            'quantity' => 1,

            'unit_price' => function (array $attributes) {
                return ProductVariant::findOrFail(
                    $attributes['variant_id']
                )->price;
            },

            'product_label' => function (array $attributes) {
                $variant = ProductVariant::with('product')
                    ->findOrFail($attributes['variant_id']);

                return $variant->product->name
                    .' / '.$variant->size
                    .' / '.$variant->color;
            },
        ];
    }
}
