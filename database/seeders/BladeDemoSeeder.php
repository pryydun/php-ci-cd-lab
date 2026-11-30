<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BladeDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = User::firstOrNew(['email' => 'lab7.admin@example.test']);
            if ($admin->exists && $admin->role !== 'admin') {
                throw new \RuntimeException('Демонстраційна адреса адміністратора зайнята іншою роллю.');
            }
            if (! $admin->exists) {
                $admin->fill(['name' => 'Адміністратор демонстрації', 'password' => 'Lab7Admin2026!', 'is_active' => true]);
                $admin->role = 'admin';
                $admin->save();
            }
            $customer = User::where('email', 'lab7.customer@example.test')->first();
            if ($customer && $customer->role !== 'customer') {
                throw new \RuntimeException('Демонстраційна адреса покупця належить іншій ролі; наявний запис не змінено.');
            }
            $customer ??= Customer::create([
                'email' => 'lab7.customer@example.test', 'name' => 'Демонстраційний покупець',
                'password' => 'Lab7Customer2026!', 'phone' => '0501234567',
                'default_address' => 'м. Івано-Франківськ, вул. Навчальна, 7',
                'registered_at' => now(), 'is_active' => true,
            ]);
            $category = Category::firstOrCreate(['slug' => 'lab7-demo-clothes'], ['name' => 'Одяг для демонстрації', 'description' => 'Дані лабораторної №7', 'is_active' => true]);
            $variants = [];
            foreach (range(1, 12) as $number) {
                $product = Product::firstOrCreate(['name' => 'Навчальна футболка '.$number, 'brand' => 'Lab7'], ['category_id' => $category->id, 'description' => 'Бавовняна футболка для демонстрації каталогу.', 'is_active' => true]);
                $variants[] = ProductVariant::firstOrCreate(['sku' => 'LAB7-DEMO-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)], [
                    'product_id' => $product->id, 'size' => $number % 2 ? 'M' : 'L',
                    'color' => $number % 2 ? 'Синій' : 'Білий', 'price' => 400 + $number * 10, 'stock' => 20,
                ]);
            }
            $cart = Cart::firstOrCreate(['customer_id' => $customer->id], ['currency' => 'UAH']);
            if ($cart->wasRecentlyCreated) {
                $cart->variants()->sync([$variants[0]->id => ['quantity' => 2], $variants[1]->id => ['quantity' => 1]]);
            }
            // A completed historical example is added once; existing stock and records stay unchanged.
            $order = Order::firstOrCreate(['checkout_key' => 'lab7-demo-history'], [
                'customer_id' => $customer->id, 'status' => 'completed',
                'recipient_name' => $customer->name, 'recipient_phone' => '0501234567',
                'delivery_address' => 'м. Івано-Франківськ, вул. Навчальна, 7', 'total' => $variants[2]->price,
            ]);
            if ($order->wasRecentlyCreated) {
                $order->items()->create(['variant_id' => $variants[2]->id, 'quantity' => 1, 'unit_price' => $variants[2]->price, 'product_label' => $variants[2]->product->name.' / '.$variants[2]->size.' / '.$variants[2]->color]);
            }
        });
    }
}
