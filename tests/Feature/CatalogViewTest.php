<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\BladeDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogViewTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function variantData(ProductVariant $v): array
    {
        return $v->only(['product_id', 'sku', 'size', 'color', 'price', 'stock']);
    }

    public function test_all_resource_pages_render_html_and_relationships(): void
    {
        $this->actingAs($this->admin());
        $customer = Customer::factory()->create();
        $variant = ProductVariant::factory()->create();
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $cartItem = CartItem::factory()->create(['cart_id' => $cart->id, 'variant_id' => $variant->id]);
        $order = Order::factory()->create(['customer_id' => $customer->id]);
        $orderItem = OrderItem::factory()->create(['order_id' => $order->id, 'variant_id' => $variant->id]);
        $cases = [
            ['catalog', $variant->product, $variant->product->name],
            ['ui.categories', $variant->product->category, $variant->product->category->name],
            ['ui.variants', $variant, $variant->sku], ['ui.customers', $customer, $customer->name],
            ['ui.carts', $cart, $customer->name], ['ui.cart-items', $cartItem, $variant->sku],
            ['ui.orders', $order, $customer->name], ['ui.order-items', $orderItem, $orderItem->product_label],
        ];
        $this->get('/')->assertOk()->assertSee('Інтернет-магазин');
        foreach ($cases as [$route, $model, $text]) {
            $this->get(route($route.'.index'))->assertOk()->assertSee($text)->assertSee('Додати новий запис');
            $this->get(route($route.'.show', $model))->assertOk()->assertSee($text);
            $this->get(route($route.'.create'))->assertOk();
            $this->get(route($route.'.edit', $model))->assertOk()->assertSee('name="_method" value="PUT"', false);
        }
    }

    public function test_product_crud_uses_redirects_flash_and_archive(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create();
        $data = ['name' => 'Тестова сукня', 'brand' => 'Навчальний бренд', 'description' => 'Опис', 'category_id' => $category->id, 'is_active' => 1];
        $this->post(route('catalog.store'), $data)->assertRedirect(route('catalog.index'))->assertSessionHas('success');
        $product = Product::where('name', $data['name'])->firstOrFail();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);
        $data['name'] = 'Оновлена сукня';
        $this->put(route('catalog.update', $product), $data)->assertRedirect(route('catalog.index'))->assertSessionHas('success');
        $this->get(route('catalog.index'))->assertSee('Оновлена сукня');
        $this->delete(route('catalog.destroy', $product))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    }

    public function test_category_crud_keeps_own_slug_and_rejects_duplicates(): void
    {
        $this->actingAs($this->admin());
        $data = ['name' => 'Сукні', 'slug' => 'dresses', 'is_active' => 1];
        $this->post(route('ui.categories.store'), $data)->assertRedirect()->assertSessionHas('success');
        $category = Category::where('slug', 'dresses')->firstOrFail();
        $this->put(route('ui.categories.update', $category), $data)->assertSessionHasNoErrors();
        $other = Category::factory()->create();
        $this->put(route('ui.categories.update', $category), array_replace($data, ['slug' => $other->slug]))->assertSessionHasErrors('slug');
        $this->delete(route('ui.categories.destroy', $category))->assertSessionHas('success');
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_variant_crud_unique_sku_and_invalid_values(): void
    {
        $this->actingAs($this->admin());
        $product = Product::factory()->create();
        $data = ['product_id' => $product->id, 'sku' => 'TEST-UI-001', 'size' => 'M', 'color' => 'Синій', 'price' => 500, 'stock' => 10];
        $this->post(route('ui.variants.store'), $data)->assertRedirect()->assertSessionHas('success');
        $variant = ProductVariant::where('sku', $data['sku'])->firstOrFail();
        $this->put(route('ui.variants.update', $variant), array_replace($data, ['price' => 550]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertEquals('550.00', $variant->fresh()->price);
        $other = ProductVariant::factory()->create();
        $this->put(route('ui.variants.update', $variant), array_replace($data, ['sku' => $other->sku]))->assertSessionHasErrors('sku');
        $this->post(route('ui.variants.store'), array_replace($data, ['price' => 'invalid', 'stock' => -1]))->assertSessionHasErrors(['sku', 'price', 'stock']);
        $this->delete(route('ui.variants.destroy', $variant))->assertSessionHas('success');
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
    }

    public function test_customer_crud_preserves_password_and_own_unique_fields(): void
    {
        $this->actingAs($this->admin());
        $data = ['name' => 'Тестова покупчиня', 'email' => 'customer-ui@example.test', 'password' => 'Password123!', 'loyalty_code' => 'UI-001', 'is_active' => 1];
        $this->post(route('ui.customers.store'), $data)->assertRedirect()->assertSessionHas('success');
        $customer = Customer::where('email', $data['email'])->firstOrFail();
        $hash = $customer->password;
        $this->put(route('ui.customers.update', $customer), array_replace($data, ['password' => '', 'name' => 'Оновлена покупчиня']))->assertSessionHasNoErrors();
        $this->assertSame($hash, $customer->fresh()->password);
        $this->assertSame('customer', $customer->role);
        $this->delete(route('ui.customers.destroy', $customer))->assertSessionHas('success');
        $this->assertFalse($customer->fresh()->is_active);
    }

    public function test_validation_restores_input_select_and_checkbox_state(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create();
        $this->from(route('catalog.create'))->post(route('catalog.store'), ['name' => 'А', 'brand' => 'Збережений бренд', 'category_id' => $category->id, 'is_active' => 1])->assertRedirect(route('catalog.create'))->assertSessionHasErrors('name')->assertSessionHasInput('brand', 'Збережений бренд');
        $this->get(route('catalog.create'))->assertSee('Збережений бренд')->assertSee('value="'.$category->id.'" selected', false)->assertSee('is-invalid');
        $customer = Customer::factory()->create();
        $variant = ProductVariant::factory()->create(['stock' => 3]);
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $cart->variants()->sync([$variant->id => ['quantity' => 1]]);
        $this->from(route('ui.carts.edit', $cart))->put(route('ui.carts.update', $cart), ['customer_id' => $customer->id, 'selection_submitted' => 1, 'variants' => [$variant->id], 'quantities' => [$variant->id => 5]])->assertSessionHasErrors('quantities.'.$variant->id);
        $this->get(route('ui.carts.edit', $cart))->assertSee('value="'.$variant->id.'" checked', false)->assertSee('value="5"', false);
        $this->from(route('ui.carts.edit', $cart))->put(route('ui.carts.update', $cart), ['customer_id' => '', 'selection_submitted' => 1, 'quantities' => [$variant->id => 1]])->assertSessionHasErrors('customer_id');
        $this->get(route('ui.carts.edit', $cart))->assertDontSee('value="'.$variant->id.'" checked', false);
    }

    public function test_cart_crud_and_sync_detach_all(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer);
        $a = ProductVariant::factory()->create(['stock' => 10]);
        $b = ProductVariant::factory()->create(['stock' => 10]);
        $data = ['customer_id' => $customer->id, 'selection_submitted' => 1, 'variants' => [$a->id, $b->id], 'quantities' => [$a->id => 2, $b->id => 1]];
        $this->post(route('ui.carts.store'), $data)->assertRedirect()->assertSessionHas('success');
        $cart = $customer->cart()->firstOrFail();
        $this->assertCount(2, $cart->variants);
        $this->put(route('ui.carts.update', $cart), array_replace($data, ['variants' => [$a->id]]))->assertSessionHasNoErrors();
        $this->assertCount(1, $cart->fresh()->variants);
        unset($data['variants']);
        $this->put(route('ui.carts.update', $cart), $data)->assertSessionHasNoErrors();
        $this->assertCount(0, $cart->fresh()->variants);
        $this->delete(route('ui.carts.destroy', $cart))->assertSessionHas('success');
        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
    }

    public function test_cart_item_crud_validation_and_ownership(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer);
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $variant = ProductVariant::factory()->create(['stock' => 5]);
        $data = ['cart_id' => $cart->id, 'variant_id' => $variant->id, 'quantity' => 2];
        $this->post(route('ui.cart-items.store'), $data)->assertSessionHas('success');
        $item = $cart->items()->firstOrFail();
        $this->put(route('ui.cart-items.update', $item), array_replace($data, ['quantity' => 3]))->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->quantity);
        $this->put(route('ui.cart-items.update', $item), array_replace($data, ['quantity' => 6]))->assertSessionHasErrors('quantity');
        $foreign = Cart::factory()->create();
        $this->put(route('ui.cart-items.update', $item), array_replace($data, ['cart_id' => $foreign->id]))->assertForbidden();
        $this->delete(route('ui.cart-items.destroy', $item))->assertSessionHas('success');
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_checkout_duplicate_request_status_and_delete(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer);
        $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 10]);
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $cart->variants()->sync([$variant->id => ['quantity' => 2]]);
        $data = ['customer_id' => $customer->id, 'recipient_name' => 'Покупець', 'recipient_phone' => '0501234567', 'delivery_address' => 'Івано-Франківськ', 'checkout_key' => 'ui-checkout', 'expected_total' => 1000];
        $this->get(route('ui.orders.create'))->assertOk()->assertSee('1 000.00', false);
        $this->post(route('ui.orders.store'), $data)->assertRedirect()->assertSessionHas('success');
        $order = Order::firstOrFail();
        $this->post(route('ui.orders.store'), $data)->assertRedirect(route('ui.orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(8, $variant->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->actingAs($this->admin());
        $this->delete(route('ui.orders.destroy', $order))->assertSessionHasErrors('record');
        $this->put(route('ui.orders.update', $order), array_replace($data, ['status' => 'cancelled']))->assertSessionHas('success');
        $this->assertEquals(10, $variant->fresh()->stock);
        $this->put(route('ui.orders.update', $order), array_replace($data, ['status' => 'cancelled']))->assertSessionHasErrors('status');
        $this->assertEquals(10, $variant->fresh()->stock);
        $this->delete(route('ui.orders.destroy', $order))->assertSessionHas('success');
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_order_item_crud_recalculates_stock_total_and_preserves_snapshot(): void
    {
        $this->actingAs($this->admin());
        $order = Order::factory()->create(['status' => 'new', 'total' => 100]);
        OrderItem::factory()->create(['order_id' => $order->id, 'quantity' => 1, 'unit_price' => 100]);
        $variant = ProductVariant::factory()->create(['stock' => 10, 'price' => 500]);
        $this->post(route('ui.order-items.store'), ['order_id' => $order->id, 'variant_id' => $variant->id, 'quantity' => 2])->assertSessionHas('success');
        $line = OrderItem::where('variant_id', $variant->id)->firstOrFail();
        $this->assertEquals(1100, $order->fresh()->total);
        $this->assertEquals(8, $variant->fresh()->stock);
        $variant->update(['price' => 999]);
        $this->put(route('ui.order-items.update', $line), ['quantity' => 3, 'unit_price' => 1])->assertSessionHas('success');
        $this->assertEquals(1600, $order->fresh()->total);
        $this->assertEquals(500, $line->fresh()->unit_price);
        $this->assertEquals(7, $variant->fresh()->stock);
        $this->put(route('ui.order-items.update', $line), ['quantity' => 100])->assertSessionHasErrors('quantity');
        $this->assertEquals(7, $variant->fresh()->stock);
        $this->delete(route('ui.order-items.destroy', $line))->assertSessionHas('success');
        $this->assertEquals(10, $variant->fresh()->stock);
        $this->assertEquals(100, $order->fresh()->total);
        $this->delete(route('ui.order-items.destroy', $order->items()->first()))->assertSessionHasErrors('record');
    }

    public function test_private_records_and_mutations_are_protected(): void
    {
        $this->get(route('ui.carts.index'))->assertRedirect(route('login'));
        $this->post(route('catalog.store'), [])->assertForbidden();
        $customer = Customer::factory()->create();
        $this->actingAs($customer);
        $foreignCart = Cart::factory()->create();
        $foreignOrder = Order::factory()->create();
        $this->get(route('ui.carts.show', $foreignCart))->assertForbidden();
        $this->delete(route('ui.carts.destroy', $foreignCart))->assertForbidden();
        $this->get(route('ui.orders.show', $foreignOrder))->assertForbidden();
        $this->get(route('ui.customers.index'))->assertForbidden();
        $this->get(route('catalog.create'))->assertForbidden();
        $this->get(route('ui.order-items.create'))->assertForbidden();
        $this->get(route('ui.carts.index'))->assertDontSee($foreignCart->customer->name);
    }

    public function test_forms_have_csrf_delete_spoofing_and_output_is_escaped(): void
    {
        $this->actingAs($this->admin());
        Product::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->get(route('catalog.index'))->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('name="_token"', false)->assertSee('value="DELETE"', false)->assertSee('confirm(', false);
        $this->get(route('catalog.create'))->assertSee('name="_token"', false);
    }

    public function test_pagination_and_filters_work(): void
    {
        Product::factory()->count(11)->create();
        $wanted = ProductVariant::factory()->create(['size' => 'UNIQUE-SIZE', 'price' => 123]);
        $this->get(route('catalog.index'))->assertOk()->assertSee('page=2', false);
        $this->get(route('catalog.index', ['size' => 'UNIQUE-SIZE', 'min_price' => 120, 'max_price' => 125]))->assertOk()->assertSee($wanted->product->name);
        $this->get(route('catalog.index', ['size' => 'UNIQUE-SIZE', 'max_price' => 100]))->assertDontSee($wanted->product->name);
    }

    public function test_demo_seeder_is_repeatable_and_does_not_overwrite_existing_data(): void
    {
        $existing = ProductVariant::factory()->create(['stock' => 77]);
        $this->seed(BladeDemoSeeder::class);
        $counts = [User::count(), Product::count(), ProductVariant::count(), CartItem::count(), OrderItem::count()];
        $demo = User::where('email', 'lab7.customer@example.test')->firstOrFail();
        $demo->update(['name' => 'Змінене користувачем ім’я']);
        $this->seed(BladeDemoSeeder::class);
        $this->assertSame($counts, [User::count(), Product::count(), ProductVariant::count(), CartItem::count(), OrderItem::count()]);
        $this->assertSame('Змінене користувачем ім’я', $demo->fresh()->name);
        $this->assertSame(77, $existing->fresh()->stock);
    }

    public function test_login_registration_and_logout_html_flow(): void
    {
        $this->get('/login')->assertOk()->assertSee('Вхід');
        $this->get('/register')->assertOk()->assertSee('Реєстрація');
        $this->post('/register', ['name' => 'Новий покупець', 'email' => 'html@example.test', 'password' => 'Password123!', 'role' => 'admin'])->assertRedirect(route('home'));
        $this->assertSame('customer', User::where('email', 'html@example.test')->first()->role);
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post('/login', ['email' => 'html@example.test', 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'html@example.test', 'password' => 'Password123!'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_real_csrf_middleware_rejects_missing_token(): void
    {
        $this->actingAs($this->admin());
        $this->app['env'] = 'local';
        $this->post(route('catalog.store'), [])->assertStatus(419);
        $this->withSession(['_token' => 'test-csrf-token'])
            ->post(route('catalog.store'), ['_token' => 'test-csrf-token'])
            ->assertSessionHasErrors('name');
    }

    public function test_checkout_validation_keeps_cart_and_stock_and_old_contacts(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer);
        $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 10]);
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $cart->variants()->sync([$variant->id => ['quantity' => 2]]);
        $data = ['customer_id' => $customer->id, 'recipient_name' => 'Збережене ім’я', 'recipient_phone' => '', 'delivery_address' => 'Адреса', 'checkout_key' => 'bad-checkout', 'expected_total' => 1000];
        $this->from(route('ui.orders.create'))->post(route('ui.orders.store'), $data)->assertSessionHasErrors('recipient_phone')->assertSessionHasInput('recipient_name', 'Збережене ім’я');
        $this->get(route('ui.orders.create'))->assertSee('Збережене ім’я');
        $data['recipient_phone'] = '0501234567';
        $data['expected_total'] = 800;
        $this->post(route('ui.orders.store'), $data)->assertSessionHasErrors('expected_total');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertEquals(10, $variant->fresh()->stock);
    }

    public function test_confirmed_order_lines_and_linked_variants_are_protected(): void
    {
        $this->actingAs($this->admin());
        $order = Order::factory()->create(['status' => 'confirmed']);
        $line = OrderItem::factory()->create(['order_id' => $order->id]);
        $stock = $line->variant->stock;
        $this->put(route('ui.order-items.update', $line), ['quantity' => 10])->assertSessionHasErrors('record');
        $this->delete(route('ui.order-items.destroy', $line))->assertSessionHasErrors('record');
        $this->delete(route('ui.variants.destroy', $line->variant))->assertSessionHasErrors('record');
        $this->assertSame($stock, $line->variant->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['id' => $line->id]);
    }

    public function test_disabled_customer_cannot_access_private_pages(): void
    {
        $customer = Customer::factory()->create(['is_active' => false]);
        $this->actingAs($customer);
        $this->get(route('ui.carts.index'))->assertForbidden();
        $this->get(route('ui.orders.index'))->assertForbidden();
    }
}
