<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentRelationsTest extends TestCase
{
    use RefreshDatabase;

    // Перевірка зв'язку 1:1
    public function test_one_to_one_relationship(): void
    {
        $customer = Customer::factory()->create();

        $cart = $customer->cart()->create([
            'currency' => 'UAH',
        ]);

        $this->assertEquals(
            $cart->id,
            $customer->cart->id
        );

        $this->assertEquals(
            $customer->id,
            $cart->customer->id
        );
    }

    // Перевірка зв'язку 1:M
    public function test_one_to_many_relationship(): void
    {
        $category = Category::factory()->create();

        $products = Product::factory()
            ->count(2)
            ->create([
                'category_id' => $category->id,
            ]);

        $this->assertCount(2, $category->products);

        $this->assertEquals(
            $category->id,
            $products->first()->category->id
        );
    }

    // Перевірка зв'язку M:M
    public function test_many_to_many_relationship(): void
    {
        $customer = Customer::factory()->create();

        $cart = $customer->cart()->create([
            'currency' => 'UAH',
        ]);

        $variants = ProductVariant::factory()
            ->count(2)
            ->create();

        $cart->variants()->attach([
            $variants[0]->id => ['quantity' => 2],
            $variants[1]->id => ['quantity' => 1],
        ]);

        $this->assertCount(2, $cart->variants);

        $this->assertEquals(
            $cart->id,
            $variants[0]->carts->first()->id
        );

        $cart->variants()->sync([
            $variants[0]->id => ['quantity' => 3],
        ]);

        $this->assertCount(
            1,
            $cart->fresh()->variants
        );

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $variants[0]->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseMissing('cart_items', [
            'cart_id' => $cart->id,
            'variant_id' => $variants[1]->id,
        ]);
    }
}
