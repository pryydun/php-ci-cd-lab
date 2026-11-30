<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ApiDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Демонстраційні дані дозволені лише у local/testing.');
        }
        $password = getenv('LAB8_DEMO_PASSWORD');
        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Установіть LAB8_DEMO_PASSWORD (мінімум 12 символів).');
        }
        $users = [];
        foreach (['owner' => 'admin', 'other' => 'admin', 'customer' => 'customer', 'customer2' => 'customer'] as $key => $role) {
            $user = User::firstOrNew(['email' => 'lab8.'.$key.'@example.test']);
            if (! $user->exists) {
                $user->forceFill(['name' => 'Лаб. 8 — '.$key, 'role' => $role, 'password' => Hash::make($password), 'is_active' => true, 'registered_at' => now()])->save();
            }
            $users[$key] = $user;
        }
        $category = Category::firstOrNew(['slug' => 'lab8-clothing']);
        if (! $category->exists) {
            $category->forceFill(['name' => 'Одяг — лабораторна 8', 'is_active' => true, 'user_id' => $users['owner']->id])->save();
        }
        foreach (['owner', 'other'] as $key) {
            $sku = 'LAB8-'.strtoupper($key).'-M';
            if (ProductVariant::where('sku', $sku)->exists()) {
                continue;
            }
            $product = new Product(['category_id' => $category->id, 'name' => 'Лляна сукня — '.$key, 'brand' => 'Навчальний бренд', 'description' => 'Демонстрація авторизації.', 'is_active' => true]);
            $product->user_id = $users[$key]->id;
            $product->save();
            $product->variants()->create(['sku' => $sku, 'size' => 'M', 'color' => 'Синій', 'price' => 1200, 'stock' => 20]);
        }
    }
}
