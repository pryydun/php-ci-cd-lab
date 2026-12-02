<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ProductApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function bearer(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_registration_hashes_password_and_cannot_escalate_role(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Нова покупчиня', 'email' => 'new@example.test',
            'password' => 'TestPassword123!', 'password_confirmation' => 'TestPassword123!', 'role' => 'admin',
        ])->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonMissingPath('user.password');
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('TestPassword123!', $user->password));
        $this->assertNotSame($response->json('token'), PersonalAccessToken::first()->token);
        $this->app['auth']->forgetGuards();
        $this->withToken($response->json('token'))->getJson('/api/v1/carts')->assertOk();
    }

    public function test_registration_requires_matching_confirmation(): void
    {
        $this->postJson('/api/v1/register', ['name' => 'Tester', 'email' => 'new@example.test', 'password' => 'TestPassword123!'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_real_login_token_is_revoked_on_logout_only_for_current_device(): void
    {
        $user = $this->admin();
        $other = $user->createToken('other-device')->plainTextToken;
        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/products', ['name' => 'Сукня', 'brand' => 'Test'])->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/products', ['name' => 'Сукня', 'brand' => 'Test'])->assertUnauthorized();
        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->postJson('/api/v1/products', ['name' => 'Сукня', 'brand' => 'Test'])->assertCreated();
    }

    public function test_login_rejects_invalid_credentials_and_inactive_accounts(): void
    {
        $user = $this->admin();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $user->update(['is_active' => false]);
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_public_catalog_has_pagination_relations_filters_and_no_secrets(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'DEMO', 'price' => 500]);
        Product::factory()->count(12)->create();
        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(10, 'data')->assertJsonStructure(['links', 'meta']);
        $this->getJson('/api/v1/products?size=DEMO&min_price=400&max_price=600')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $product->id);
        $this->getJson('/api/v1/products/'.$product->id)->assertOk()->assertJsonStructure(['data' => ['category', 'variants']])->assertJsonMissingPath('data.password');
        $this->getJson('/api/v1/products/999999')->assertNotFound();
        $this->getJson('/api/v1/products?per_page=1000')->assertUnprocessable();
    }

    public function test_missing_or_invalid_token_is_401_even_without_accept_header(): void
    {
        $this->post('/api/v1/products', [])->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
        $this->withToken('invalid')->deleteJson('/api/v1/products/999')->assertUnauthorized();
    }

    public function test_admin_owner_crud_ignores_forged_owner_and_archives_history(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $id = $this->bearer($admin)->postJson('/api/v1/products', ['name' => 'Лляна сукня', 'brand' => 'Test', 'user_id' => $other->id])
            ->assertCreated()->assertJsonPath('data.owner_id', $admin->id)->assertJsonPath('data.is_active', true)->json('data.id');
        $this->bearer($admin)->putJson('/api/v1/products/'.$id, ['name' => 'Оновлена сукня', 'user_id' => $other->id])
            ->assertOk()->assertJsonPath('data.owner_id', $admin->id);
        $this->bearer($admin)->deleteJson('/api/v1/products/'.$id)->assertNoContent();
        $this->assertDatabaseHas('products', ['id' => $id, 'is_active' => false]);
        $this->getJson('/api/v1/products/'.$id)->assertNotFound();
    }

    public function test_another_admin_cannot_update_delete_or_use_legacy_bypass(): void
    {
        $owner = $this->admin();
        $intruder = $this->admin();
        $product = Product::factory()->create(['user_id' => $owner->id]);
        $this->bearer($intruder)->patchJson('/api/v1/products/'.$product->id, ['name' => 'Hacked'])->assertForbidden();
        $this->bearer($intruder)->deleteJson('/api/v1/products/'.$product->id)->assertForbidden();
        $this->actingAs($intruder)->withHeader('X-App-Client', 'ClothingStoreClient')->patchJson('/products/'.$product->id, ['name' => 'Hacked'])->assertForbidden();
        $this->assertNotSame('Hacked', $product->fresh()->name);
    }

    public function test_customer_cannot_manage_catalog_and_admin_validation_is_422(): void
    {
        $this->bearer(User::factory()->create())->postJson('/api/v1/products', ['name' => 'Сукня', 'brand' => 'Test'])->assertForbidden();
        $this->bearer($this->admin())->postJson('/api/v1/products', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'brand']);
    }

    public function test_categories_and_variants_enforce_parent_ownership(): void
    {
        $owner = $this->admin();
        $intruder = $this->admin();
        $category = Category::factory()->create(['user_id' => $owner->id]);
        $product = Product::factory()->create(['user_id' => $owner->id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $this->getJson('/api/v1/categories/'.$category->id)->assertOk();
        $this->getJson('/api/v1/variants/'.$variant->id)->assertOk();
        $this->bearer($intruder)->patchJson('/api/v1/categories/'.$category->id, ['name' => 'Hacked'])->assertForbidden();
        $this->bearer($intruder)->deleteJson('/api/v1/categories/'.$category->id)->assertForbidden();
        $this->bearer($intruder)->patchJson('/api/v1/variants/'.$variant->id, ['stock' => 0])->assertForbidden();
        $this->bearer($intruder)->deleteJson('/api/v1/variants/'.$variant->id)->assertForbidden();
        $this->bearer($intruder)->postJson('/api/v1/variants', ['product_id' => $product->id, 'sku' => 'NEW-SKU', 'size' => 'M', 'color' => 'Blue', 'price' => 500, 'stock' => 2])->assertForbidden();
        $this->bearer($owner)->patchJson('/api/v1/variants/'.$variant->id, ['stock' => 7])->assertOk()->assertJsonPath('data.stock', 7);
    }
}
