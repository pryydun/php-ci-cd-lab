<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_products_returns_200(): void
    {
        Product::factory()
            ->count(2)
            ->has(ProductVariant::factory()->count(2), 'variants')
            ->create();

        $this->getJson('/products')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'category',
                        'variants',
                    ],
                ],
            ]);
    }

    public function test_nonexistent_product_returns_404(): void
    {
        $this->getJson('/products/999')
            ->assertNotFound()
            ->assertJson([
                'status' => 'error',
                'message' => 'Товар не знайдено',
            ]);
    }

    public function test_post_without_header_returns_403(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->postJson('/products', [
                'name' => 'Жіноча сукня',
                'description' => 'Літня сукня',
                'brand' => 'Zara',
                'price' => 1200,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_post_with_header_returns_201(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withHeader('X-App-Client', 'ClothingStoreClient')
            ->postJson('/products', [
                'name' => 'Жіноча сукня',
                'description' => 'Літня сукня',
                'brand' => 'Zara',
                'price' => 1200,
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.name', 'Жіноча сукня')
            ->assertJsonPath('data.brand', 'Zara')
            ->assertJsonCount(1, 'data.variants')
            ->assertHeader('X-Security-Policy', 'Enforced');

        $this->assertDatabaseHas('products', [
            'name' => 'Жіноча сукня',
            'brand' => 'Zara',
        ]);

        $this->assertDatabaseHas('product_variants', [
            'price' => 1200,
        ]);
    }

    public function test_invalid_product_returns_422(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withHeader('X-App-Client', 'ClothingStoreClient')
            ->postJson('/products', [
                'description' => 'Літня сукня',
                'brand' => 'Zara',
                'price' => 1200,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_customer_cannot_create_product(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer)
            ->withHeader('X-App-Client', 'ClothingStoreClient')
            ->postJson('/products', [
                'name' => 'T-shirt',
                'description' => 'Cotton T-shirt',
                'brand' => 'Liwix',
                'price' => 500,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_products_can_be_filtered(): void
    {
        $product = Product::factory()->create();

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'price' => 500,
        ]);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'price' => 900,
        ]);

        $this->getJson('/products?size=M&color=Black&max_price=600')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.variants')
            ->assertJsonPath('data.0.variants.0.size', 'M');
    }
}
