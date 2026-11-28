<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        Category::factory()
            ->count(5)
            ->has(
                Product::factory()
                    ->count(4)
                    ->has(
                        ProductVariant::factory()->count(2),
                        'variants'
                    ),
                'products'
            )
            ->create();

        $customers = Customer::factory()
            ->count(5)
            ->create();

        $variants = ProductVariant::orderBy('id')->get();

        foreach ($customers as $index => $customer) {
            $cart = Cart::factory()->create([
                'customer_id' => $customer->id,
            ]);

            $selected = $variants
                ->slice($index * 4, 4)
                ->values();

            foreach ($selected->take(2) as $variant) {
                CartItem::factory()->create([
                    'cart_id' => $cart->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ]);
            }

            $order = Order::factory()->create([
                'customer_id' => $customer->id,
            ]);

            $total = 0;

            foreach ($selected->slice(2, 2) as $variant) {
                $item = OrderItem::factory()->create([
                    'order_id' => $order->id,
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                ]);

                $total += $item->quantity * (float) $item->unit_price;

                $variant->decrement('stock', $item->quantity);
            }

            $order->update([
                'total' => round($total, 2),
            ]);
        }
    }
}
