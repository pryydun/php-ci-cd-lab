<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDatabaseTest extends TestCase
{
    use RefreshDatabase;

    // Перевірка доступу неавторизованого користувача
    public function test_guest_cannot_access_cart(): void
    {
        $this->getJson('/cart')
            ->assertUnauthorized();
    }

    // Створення та синхронізація кошика
    public function test_customer_can_create_and_sync_cart(): void
    {
        $customer = Customer::factory()->create();

        $variants = ProductVariant::factory()
            ->count(2)
            ->create([
                'price' => 500,
                'stock' => 10,
            ]);

        $this->actingAs($customer)
            ->postJson('/cart', [
                'items' => [
                    [
                        'variant_id' => $variants[0]->id,
                        'quantity' => 2,
                    ],
                    [
                        'variant_id' => $variants[1]->id,
                        'quantity' => 1,
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('total_quantity', 3)
            ->assertJsonCount(2, 'items');

        $this->patchJson('/cart', [
            'items' => [
                [
                    'variant_id' => $variants[0]->id,
                    'quantity' => 1,
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('total_quantity', 1)
            ->assertJsonCount(1, 'items');

        $this->assertDatabaseCount('cart_items', 1);

        $this->assertDatabaseHas('cart_items', [
            'variant_id' => $variants[0]->id,
            'quantity' => 1,
        ]);
    }

    // Перевірка недостатнього залишку
    public function test_cart_rejects_insufficient_stock(): void
    {
        $customer = Customer::factory()->create();

        $variant = ProductVariant::factory()->create([
            'stock' => 2,
        ]);

        $this->actingAs($customer)
            ->postJson('/cart', [
                'items' => [
                    [
                        'variant_id' => $variant->id,
                        'quantity' => 5,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'items.0.quantity',
            ]);

        $this->assertDatabaseCount('cart_items', 0);
    }

    // Оновлення залишку адміністратором
    public function test_admin_can_update_stock(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'stock' => 10,
        ]);

        $this->actingAs($admin)
            ->patchJson("/variants/{$variant->id}/stock", [
                'stock' => 25,
            ])
            ->assertOk()
            ->assertJsonPath('data.stock', 25);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 25,
        ]);
    }

    // Заборона зміни залишку покупцем
    public function test_customer_cannot_update_stock(): void
    {
        $customer = Customer::factory()->create();

        $variant = ProductVariant::factory()->create([
            'stock' => 10,
        ]);

        $this->actingAs($customer)
            ->patchJson("/variants/{$variant->id}/stock", [
                'stock' => 100,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 10,
        ]);
    }

    // Оформлення та скасування замовлення
    public function test_checkout_and_cancellation(): void
    {
        $customer = Customer::factory()->create();

        $variant = ProductVariant::factory()->create([
            'price' => 500,
            'stock' => 10,
        ]);

        $this->actingAs($customer)
            ->postJson('/cart', [
                'items' => [
                    [
                        'variant_id' => $variant->id,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->assertCreated();

        $payload = [
            'recipient_name' => 'Test Customer',
            'recipient_phone' => '0501234567',
            'delivery_address' => 'Test address',
            'checkout_key' => 'test-checkout-001',
            'expected_total' => 1000,
        ];

        $response = $this->postJson('/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'new')
            ->assertJsonCount(1, 'data.items');

        $orderId = $response->json('data.id');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'customer_id' => $customer->id,
            'total' => 1000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'unit_price' => 500,
        ]);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 8,
        ]);

        $this->assertDatabaseCount('cart_items', 0);

        // Повторний запит не створює нового замовлення
        $this->postJson('/orders', $payload)
            ->assertOk()
            ->assertJsonPath('data.id', $orderId);

        $this->assertDatabaseCount('orders', 1);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 8,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patchJson("/orders/{$orderId}/status", [
                'status' => 'cancelled',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 10,
        ]);
    }

    // Перевірка зміни вартості замовлення
    public function test_checkout_rejects_changed_total(): void
    {
        $customer = Customer::factory()->create();

        $variant = ProductVariant::factory()->create([
            'price' => 500,
            'stock' => 10,
        ]);

        $this->actingAs($customer)
            ->postJson('/cart', [
                'items' => [
                    [
                        'variant_id' => $variant->id,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->assertCreated();

        $this->postJson('/orders', [
            'recipient_name' => 'Test Customer',
            'recipient_phone' => '0501234567',
            'delivery_address' => 'Test address',
            'checkout_key' => 'test-checkout-002',
            'expected_total' => 800,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expected_total']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 10,
        ]);
    }

    // Реєстрація покупця та захист від зміни ролі
    public function test_customer_can_register(): void
    {
        $this->postJson('/register', [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'TestPassword123',
            'role' => 'admin',
        ])
            ->assertCreated()
            ->assertJsonPath('data.role', 'customer');

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'role' => 'customer',
        ]);

        $this->assertAuthenticated();
    }
}
