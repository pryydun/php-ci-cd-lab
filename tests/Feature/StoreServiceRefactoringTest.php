<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreServiceRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_and_variant_validation_is_shared_by_web_and_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);
        $data = ['name' => 'Категорія', 'slug' => 'lab9-category', 'is_active' => true];
        $this->post('/ui/categories', $data)->assertRedirect()->assertSessionHasNoErrors();
        $category = Category::where('slug', $data['slug'])->firstOrFail();
        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/categories', $data)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->patchJson('/api/v1/categories/'.$category->id, $data)->assertOk();
        $this->put('/ui/categories/'.$category->id, $data)->assertSessionHasNoErrors();
        $product = Product::factory()->create(['user_id' => $admin->id]);
        $variant = ['product_id' => $product->id, 'sku' => 'LAB9', 'size' => 'M', 'color' => 'Blue', 'price' => -1, 'stock' => -1];
        $this->post('/ui/variants', $variant)->assertSessionHasErrors(['price', 'stock']);
        $this->postJson('/api/v1/variants', $variant)->assertUnprocessable()->assertJsonValidationErrors(['price', 'stock']);
    }

    public function test_cart_sync_failure_preserves_previous_pivot_rows_and_currency(): void
    {
        $customer = Customer::factory()->create();
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $a = ProductVariant::factory()->create(['stock' => 10]);
        $b = ProductVariant::factory()->create(['stock' => 1]);
        $cart->variants()->sync([$a->id => ['quantity' => 2]]);
        try {
            app(CartService::class)->saveSelection($cart, ['customer_id' => $customer->id, 'variants' => [$a->id, $b->id], 'quantities' => [$a->id => 5, $b->id => 2]]);
            $this->fail('Insufficient stock must reject the selection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantities.'.$b->id, $exception->errors());
        }
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'variant_id' => $a->id, 'quantity' => 2]);
    }

    public function test_superadmin_can_manage_foreign_catalog_but_inactive_superadmin_cannot(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = Product::factory()->create(['user_id' => $owner->id]);
        $superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $this->assertTrue(Gate::forUser($superadmin)->allows('update', $product));
        Sanctum::actingAs($superadmin);
        $this->patchJson('/api/v1/products/'.$product->id, ['name' => 'Суперадміністратор'])->assertOk();
        $this->get('/catalog/'.$product->id.'/edit')->assertOk();
        $this->get('/ui/customers')->assertOk();
        $superadmin->update(['is_active' => false]);
        $this->assertFalse(Gate::forUser($superadmin)->allows('update', $product));
        $this->patchJson('/api/v1/products/'.$product->id, ['name' => 'Denied'])->assertForbidden();
    }

    public function test_api_variant_cannot_be_moved_to_another_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $a = Product::factory()->create(['user_id' => $admin->id]);
        $b = Product::factory()->create(['user_id' => $admin->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $a->id]);
        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/variants/'.$variant->id, ['product_id' => $b->id])->assertForbidden();
        $this->assertSame($a->id, $variant->fresh()->product_id);
    }

    public function test_diagnostic_is_hidden_outside_local_and_requires_authentication(): void
    {
        $this->get('/diagnostics/sentry')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['email' => 'lab9@example.test', 'is_active' => true]))->get('/diagnostics/sentry')->assertNotFound();
        $this->app->instance('env', 'local');
        $this->get('/diagnostics/sentry')->assertStatus(500);
    }

    public function test_diagnostic_never_attaches_real_customer_identity(): void
    {
        $this->app->instance('env', 'local');
        $this->actingAs(User::factory()->create(['email' => 'customer@real-domain.com', 'is_active' => true]))->get('/diagnostics/sentry')->assertForbidden();
    }
}
