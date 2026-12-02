<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebPolicySecurityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function productData(): array
    {
        return ['name' => 'Захищений товар', 'brand' => 'Навчальний бренд', 'description' => 'Опис товару', 'is_active' => 1];
    }

    public function test_new_catalog_records_get_the_authenticated_owner_despite_forged_input(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $this->actingAs($admin);

        $this->post(route('catalog.store'), $this->productData() + ['user_id' => $other->id])->assertRedirect();
        $this->assertDatabaseHas('products', ['name' => 'Захищений товар', 'user_id' => $admin->id]);

        $this->post(route('ui.categories.store'), ['name' => 'Власна категорія', 'slug' => 'owned', 'is_active' => 1, 'user_id' => $other->id])->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'owned', 'user_id' => $admin->id]);
    }

    public function test_only_owner_admin_sees_controls_and_can_mutate_a_product(): void
    {
        $owner = $this->admin();
        $other = $this->admin();
        $product = Product::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->get(route('catalog.show', $product))->assertOk()
            ->assertDontSee(route('catalog.edit', $product), false)
            ->assertDontSee(route('catalog.destroy', $product), false);
        $this->get(route('catalog.edit', $product))->assertForbidden();
        $this->put(route('catalog.update', $product), $this->productData())->assertForbidden();
        $this->delete(route('catalog.destroy', $product))->assertForbidden();
        $this->assertTrue($product->fresh()->is_active);

        $this->actingAs($owner)->get(route('catalog.show', $product))->assertOk()->assertSee(route('catalog.edit', $product), false);
        $this->get(route('catalog.edit', $product))->assertOk();
        $this->put(route('catalog.update', $product), $this->productData())->assertSessionHasNoErrors()->assertRedirect();
        $this->delete(route('catalog.destroy', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_categories_and_variants_use_the_same_ownership_rule(): void
    {
        $owner = $this->admin();
        $other = $this->admin();
        $category = Category::factory()->create(['user_id' => $owner->id]);
        $product = Product::factory()->create(['user_id' => $owner->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->actingAs($other);
        $this->get(route('ui.categories.edit', $category))->assertForbidden();
        $this->delete(route('ui.categories.destroy', $category))->assertForbidden();
        $this->get(route('ui.variants.edit', $variant))->assertForbidden();
        $this->delete(route('ui.variants.destroy', $variant))->assertForbidden();
        $this->post(route('ui.variants.store'), [
            'product_id' => $product->id, 'sku' => 'FOREIGN-SKU', 'size' => 'M', 'color' => 'Black', 'price' => 100, 'stock' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('product_variants', ['sku' => 'FOREIGN-SKU']);
    }

    public function test_a_variant_cannot_be_reassigned_even_to_another_owned_product(): void
    {
        $admin = $this->admin();
        $first = Product::factory()->create(['user_id' => $admin->id]);
        $second = Product::factory()->create(['user_id' => $admin->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $first->id]);
        $data = $variant->only(['sku', 'size', 'color', 'price', 'stock']) + ['product_id' => $second->id];

        $this->actingAs($admin)->put(route('ui.variants.update', $variant), $data)->assertForbidden();
        $this->assertSame($first->id, $variant->fresh()->product_id);
    }

    public function test_legacy_json_routes_cannot_bypass_catalog_ownership(): void
    {
        $owner = $this->admin();
        $other = $this->admin();
        $product = Product::factory()->create(['user_id' => $owner->id]);
        $category = Category::factory()->create(['user_id' => $owner->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->actingAs($other)->withHeader('X-App-Client', 'ClothingStoreClient');
        $this->patchJson(route('products.update', $product), ['name' => 'Чужий запис'])->assertForbidden();
        $this->deleteJson(route('products.destroy', $product))->assertForbidden();
        $this->patchJson(route('categories.update', $category), ['name' => 'Чужа категорія'])->assertForbidden();
        $this->deleteJson(route('categories.destroy', $category))->assertForbidden();
        $this->patchJson(route('variants.stock', $variant), ['stock' => 999])->assertForbidden();
        $this->patchJson(route('variants.update', $variant), ['price' => 1])->assertForbidden();
        $this->postJson(route('variants.store'), [
            'product_id' => $product->id, 'sku' => 'LEGACY-FOREIGN', 'size' => 'M', 'color' => 'Blue', 'price' => 100, 'stock' => 2,
        ])->assertForbidden();
    }

    public function test_guest_forms_redirect_and_customer_catalog_controls_are_hidden(): void
    {
        foreach (['catalog.create', 'ui.categories.create', 'ui.variants.create'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->get(route('catalog.index'))->assertSee(route('login'), false)->assertSee(route('register.form'), false)->assertDontSee('Додати новий запис');

        $this->actingAs(Customer::factory()->create());
        $this->get(route('catalog.index'))->assertDontSee('Додати новий запис')->assertSee('Вийти');
        $this->get(route('catalog.create'))->assertForbidden();
        $this->post(route('catalog.store'), $this->productData())->assertForbidden();
        $this->get(route('login'))->assertRedirect();
        $this->get(route('register.form'))->assertRedirect();
    }

    public function test_inactive_admin_cannot_access_or_modify_catalog(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create(['user_id' => $admin->id]);
        $admin->update(['is_active' => false]);
        $this->actingAs($admin);

        $this->get(route('catalog.index'))->assertForbidden();
        $this->get(route('catalog.edit', $product))->assertForbidden();
        $this->put(route('catalog.update', $product), $this->productData())->assertForbidden();
        $this->delete(route('catalog.destroy', $product))->assertForbidden();
        $this->getJson(route('categories.index'))->assertForbidden();
        $this->getJson(route('variants.index'))->assertForbidden();
    }

    public function test_cart_and_cart_line_parent_ids_are_immutable(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $cart = Cart::factory()->create(['customer_id' => $customer->id]);
        $otherCart = Cart::factory()->create(['customer_id' => $other->id]);
        $variant = ProductVariant::factory()->create(['stock' => 10]);
        $line = CartItem::factory()->create(['cart_id' => $cart->id, 'variant_id' => $variant->id]);
        $this->actingAs($this->admin());

        $this->put(route('ui.cart-items.update', $line), ['cart_id' => $otherCart->id, 'variant_id' => $variant->id, 'quantity' => 1])->assertForbidden();
        $third = Customer::factory()->create();
        $this->put(route('ui.carts.update', $cart), ['customer_id' => $third->id, 'quantities' => [$variant->id => 1]])->assertForbidden();
        $this->assertSame($cart->id, $line->fresh()->cart_id);
        $this->assertSame($customer->id, $cart->fresh()->customer_id);
    }

    public function test_registration_rejects_mismatching_confirmation(): void
    {
        $this->post(route('register'), [
            'name' => 'Новий покупець', 'email' => 'confirmation@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Different123!',
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'confirmation@example.test']);
        $this->assertGuest();
    }

    #[DataProvider('customerCredentialChanges')]
    public function test_web_customer_credential_changes_permanently_revoke_real_bearer_tokens(string $change): void
    {
        $admin = $this->admin();
        $customer = Customer::factory()->create(['password' => 'OldPassword123!']);
        $tokens = [
            $this->postJson('/api/v1/login', ['email' => $customer->email, 'password' => 'OldPassword123!'])
                ->assertOk()->json('token'),
            $customer->createToken('customer-model')->plainTextToken,
        ];
        $profile = $customer->only(['name', 'email']) + ['is_active' => true, 'password' => ''];

        // A normal profile edit must preserve valid credentials.
        $this->actingAs($admin, 'web')->put(route('ui.customers.update', $customer), $profile)
            ->assertSessionHasNoErrors()->assertRedirect();
        foreach ($tokens as $token) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->getJson('/api/v1/customers/'.$customer->id)->assertOk();
        }

        $this->actingAs($admin, 'web');
        if ($change === 'delete') {
            $this->delete(route('ui.customers.destroy', $customer))->assertRedirect();
        } else {
            $data = array_replace($profile, $change === 'password'
                ? ['password' => 'NewPassword123!']
                : ['is_active' => false]);
            $this->put(route('ui.customers.update', $customer), $data)
                ->assertSessionHasNoErrors()->assertRedirect();
        }

        foreach ($tokens as $token) {
            $this->assertNull(PersonalAccessToken::findToken($token));
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->getJson('/api/v1/customers/'.$customer->id)->assertUnauthorized();
        }

        // Reactivation must not restore any previously revoked credentials.
        if ($change !== 'password') {
            $this->assertFalse($customer->fresh()->is_active);
            $this->actingAs($admin, 'web')->put(route('ui.customers.update', $customer), $profile)
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertTrue($customer->fresh()->is_active);
            foreach ($tokens as $token) {
                $this->app['auth']->forgetGuards();
                $this->withToken($token)->getJson('/api/v1/customers/'.$customer->id)->assertUnauthorized();
            }
        }
    }

    public static function customerCredentialChanges(): array
    {
        return [
            'password change' => ['password'],
            'deactivation in edit form' => ['deactivate'],
            'deactivation through delete' => ['delete'],
        ];
    }
}
