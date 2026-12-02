<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StoreApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function bearer(User $user): void
    {
        // Match API login: credentials belong to User even for customer rows.
        $token = User::findOrFail($user->id)->createToken('store-security-test')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function checkoutData(array $overrides = []): array
    {
        return array_merge([
            'recipient_name' => 'Вікторія Прийдун',
            'recipient_phone' => '+380671234567',
            'delivery_address' => 'Київ, вул. Хрещатик, 1',
            'checkout_key' => 'api-test-checkout',
            'expected_total' => 200,
        ], $overrides);
    }

    public function test_private_resource_lists_require_bearer_authentication(): void
    {
        foreach (['customers', 'carts', 'cart-items', 'orders', 'order-items'] as $resource) {
            $this->getJson('/api/v1/'.$resource)->assertUnauthorized();
        }
    }

    public function test_customer_lists_are_paginated_and_scoped_to_the_owner(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $foreignCart = Cart::factory()->create(['customer_id' => $other->id]);
        $item = CartItem::factory()->create(['cart_id' => $cart->id]);
        CartItem::factory()->create(['cart_id' => $foreignCart->id]);
        $order = Order::factory()->create(['customer_id' => $customer->id]);
        $foreignOrder = Order::factory()->create(['customer_id' => $other->id]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);
        OrderItem::factory()->create(['order_id' => $foreignOrder->id]);
        $this->bearer($customer);

        foreach (['carts' => $cart, 'cart-items' => $item, 'orders' => $order, 'order-items' => $orderItem] as $resource => $record) {
            $this->getJson('/api/v1/'.$resource.'?per_page=1')->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $record->id)
                ->assertJsonPath('meta.total', 1)->assertJsonPath('meta.per_page', 1)
                ->assertJsonStructure(['data', 'links', 'meta']);
            $this->getJson('/api/v1/'.$resource.'?per_page=101')->assertUnprocessable();
        }
        $this->getJson('/api/v1/customers')->assertForbidden();
        $this->getJson('/api/v1/customers/'.$customer->id)->assertOk()->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.remember_token');
    }

    public function test_foreign_customer_records_and_parent_assignment_are_forbidden(): void
    {
        $customer = Customer::factory()->create();
        $cart = Cart::factory()->create();
        $item = CartItem::factory()->create(['cart_id' => $cart->id]);
        $order = Order::factory()->create(['customer_id' => $cart->customer_id]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id]);
        $this->bearer($customer);

        foreach (['customers' => $cart->customer, 'carts' => $cart, 'cart-items' => $item, 'orders' => $order, 'order-items' => $orderItem] as $resource => $record) {
            $this->getJson('/api/v1/'.$resource.'/'.$record->id)->assertForbidden();
            $this->patchJson('/api/v1/'.$resource.'/'.$record->id, ['quantity' => 2])->assertForbidden();
            $this->deleteJson('/api/v1/'.$resource.'/'.$record->id)->assertForbidden();
        }
        $this->postJson('/api/v1/cart-items', ['cart_id' => $cart->id, 'variant_id' => $item->variant_id, 'quantity' => 1])->assertForbidden();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'cart_id' => $cart->id]);
    }

    public function test_cart_and_line_crud_protects_stock_and_immutable_ownership(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $this->bearer($customer);

        $this->postJson('/api/v1/carts', ['customer_id' => $other->id])->assertUnprocessable();
        $cartId = $this->postJson('/api/v1/carts', ['currency' => 'UAH'])->assertCreated()->assertJsonPath('data.customer_id', $customer->id)->json('data.id');
        $this->postJson('/api/v1/carts', ['currency' => 'UAH'])->assertOk()->assertJsonPath('data.id', $cartId);
        $this->patchJson('/api/v1/carts/'.$cartId, ['customer_id' => $other->id])->assertUnprocessable();
        $this->patchJson('/api/v1/carts/'.$cartId, ['currency' => 'USD'])->assertUnprocessable();
        $this->patchJson('/api/v1/carts/'.$cartId, ['currency' => 'UAH'])->assertOk();
        $line = ['cart_id' => $cartId, 'variant_id' => $variant->id, 'quantity' => 6];
        $this->postJson('/api/v1/cart-items', $line)->assertUnprocessable();
        $line['quantity'] = 2;
        $itemId = $this->postJson('/api/v1/cart-items', $line)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/cart-items', $line)->assertUnprocessable();
        $this->patchJson('/api/v1/cart-items/'.$itemId, ['quantity' => 3, 'cart_id' => $cartId])->assertUnprocessable();
        $this->patchJson('/api/v1/cart-items/'.$itemId, ['quantity' => 3])->assertOk()->assertJsonPath('data.quantity', 3);
        $this->assertSame(5, $variant->refresh()->stock);
        $this->deleteJson('/api/v1/cart-items/'.$itemId)->assertNoContent();
        $this->deleteJson('/api/v1/carts/'.$cartId)->assertNoContent();
        $this->assertDatabaseMissing('carts', ['id' => $cartId]);
    }

    public function test_customer_admin_crud_hashes_password_and_revokes_both_token_types(): void
    {
        $this->bearer($this->admin());
        $payload = ['name' => 'API Customer', 'email' => 'customer@example.test', 'password' => 'SecurePassword123'];
        $id = $this->postJson('/api/v1/customers', $payload)->assertCreated()
            ->assertJsonPath('data.is_active', true)->assertJsonMissingPath('data.password')->json('data.id');
        $customer = Customer::findOrFail($id);
        $this->assertSame('customer', $customer->role);
        $this->assertTrue(Hash::check($payload['password'], $customer->password));
        $this->patchJson('/api/v1/customers/'.$id, ['role' => 'admin'])->assertUnprocessable();
        $this->patchJson('/api/v1/customers/'.$id, ['name' => 'Updated Customer'])->assertOk()->assertJsonPath('data.name', 'Updated Customer');
        User::findOrFail($id)->createToken('login-token');
        $customer->createToken('customer-model-token');
        $order = Order::factory()->create(['customer_id' => $id]);
        $this->deleteJson('/api/v1/customers/'.$id)->assertNoContent();
        $this->assertFalse($customer->refresh()->is_active);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_id' => $id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $id]);
    }

    public function test_inactive_customer_cannot_access_private_api(): void
    {
        $customer = Customer::factory()->create(['is_active' => false]);
        $this->bearer($customer);
        $this->getJson('/api/v1/carts')->assertForbidden();
        $this->postJson('/api/v1/carts')->assertForbidden();
        $this->getJson('/api/v1/customers/'.$customer->id)->assertForbidden();
    }

    public function test_checkout_is_transactional_idempotent_and_uses_server_prices(): void
    {
        $customer = Customer::factory()->create();
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $variant = ProductVariant::factory()->create(['price' => 100, 'stock' => 5]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'variant_id' => $variant->id, 'quantity' => 2]);
        $this->bearer($customer);
        $this->postJson('/api/v1/orders', $this->checkoutData(['expected_total' => 1]))->assertUnprocessable();
        $this->assertSame(5, $variant->refresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->postJson('/api/v1/orders', $this->checkoutData(['customer_id' => $customer->id]))->assertUnprocessable();
        $orderId = $this->postJson('/api/v1/orders', $this->checkoutData())->assertCreated()
            ->assertJsonPath('data.total', '200.00')->assertJsonPath('data.items.0.unit_price', '100.00')->json('data.id');
        $this->assertSame(3, $variant->refresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->postJson('/api/v1/orders', $this->checkoutData())->assertOk()->assertJsonPath('data.id', $orderId);
        $this->assertSame(3, $variant->refresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->bearer(Customer::factory()->create());
        $this->postJson('/api/v1/orders', $this->checkoutData())->assertConflict();
    }

    public function test_order_status_transitions_restore_stock_exactly_once_before_delete(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create(['customer_id' => $customer->id, 'total' => 200]);
        $variant = ProductVariant::factory()->create(['stock' => 3, 'price' => 100]);
        OrderItem::factory()->create(['order_id' => $order->id, 'variant_id' => $variant->id, 'quantity' => 2]);
        $this->bearer($customer);
        $this->patchJson('/api/v1/orders/'.$order->id, ['status' => 'cancelled'])->assertForbidden();
        $this->bearer($this->admin());
        $this->deleteJson('/api/v1/orders/'.$order->id)->assertUnprocessable();
        $this->patchJson('/api/v1/orders/'.$order->id, ['status' => 'completed'])->assertUnprocessable();
        $this->patchJson('/api/v1/orders/'.$order->id, ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.status', 'confirmed');
        $this->patchJson('/api/v1/orders/'.$order->id, ['status' => 'cancelled'])->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(5, $variant->refresh()->stock);
        $this->patchJson('/api/v1/orders/'.$order->id, ['status' => 'cancelled'])->assertUnprocessable();
        $this->assertSame(5, $variant->refresh()->stock);
        $this->deleteJson('/api/v1/orders/'.$order->id)->assertNoContent();
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_order_item_admin_crud_preserves_snapshots_and_recalculates_stock(): void
    {
        $order = Order::factory()->create();
        $variant = ProductVariant::factory()->create(['price' => 100, 'stock' => 10]);
        $this->bearer($order->customer);
        $payload = ['order_id' => $order->id, 'variant_id' => $variant->id, 'quantity' => 2];
        $this->postJson('/api/v1/order-items', $payload)->assertForbidden();
        $this->bearer($this->admin());
        $response = $this->postJson('/api/v1/order-items', $payload)->assertCreated()->assertJsonPath('data.unit_price', '100.00');
        $itemId = $response->json('data.id');
        $label = $response->json('data.product_label');
        $this->assertSame(8, $variant->refresh()->stock);
        $this->assertSame('200.00', $order->refresh()->total);
        $variant->update(['price' => 900]);
        $variant->product->update(['name' => 'Renamed after purchase']);
        $this->patchJson('/api/v1/order-items/'.$itemId, ['quantity' => 3, 'unit_price' => 1])->assertUnprocessable();
        $this->patchJson('/api/v1/order-items/'.$itemId, ['quantity' => 3])->assertOk()
            ->assertJsonPath('data.unit_price', '100.00')->assertJsonPath('data.product_label', $label);
        $this->assertSame(7, $variant->refresh()->stock);
        $this->assertSame('300.00', $order->refresh()->total);
        $this->deleteJson('/api/v1/order-items/'.$itemId)->assertUnprocessable();
        $extraId = $this->postJson('/api/v1/order-items', array_merge($payload, ['quantity' => 1]))->assertCreated()->json('data.id');
        $this->deleteJson('/api/v1/order-items/'.$extraId)->assertNoContent();
        $this->assertSame('300.00', $order->refresh()->total);
        $this->assertSame(7, $variant->refresh()->stock);
        $order->update(['status' => 'confirmed']);
        $this->patchJson('/api/v1/order-items/'.$itemId, ['quantity' => 4])->assertUnprocessable();
        $this->assertSame(7, $variant->refresh()->stock);
    }
}
