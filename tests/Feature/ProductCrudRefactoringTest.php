<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ProductCreatedNotification;
use App\Services\ProductService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ProductCrudRefactoringTest extends TestCase
{
    // Real commits are necessary to test outermost-transaction queue timing.
    use DatabaseMigrations;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function payload(string $sku = 'LAB9-SKU'): array
    {
        return [
            'name' => 'Лабораторна сукня', 'brand' => 'Lab9', 'description' => 'Опис',
            'category_id' => Category::factory()->create()->id, 'is_active' => true,
            'variants' => [['sku' => $sku, 'size' => 'M', 'color' => 'Blue', 'price' => 1200.50, 'stock' => 4]],
        ];
    }

    public function test_web_and_api_create_the_same_product_and_relations(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $data = $this->payload();
        $this->actingAs($admin)->post('/catalog', $data)->assertRedirect(route('catalog.index'));
        $web = Product::with('variants')->firstOrFail();
        $data['variants'][0]['sku'] = 'LAB9-API';
        Sanctum::actingAs($admin);
        $id = $this->postJson('/api/v1/products', $data)->assertCreated()->assertJsonPath('data.name', $data['name'])->json('data.id');
        $api = Product::with('variants')->findOrFail($id);
        $fields = ['name', 'brand', 'description', 'category_id', 'is_active', 'user_id'];
        $this->assertSame($web->only($fields), $api->only($fields));
        $this->assertSame($web->variants[0]->only(['size', 'color', 'price', 'stock']), $api->variants[0]->only(['size', 'color', 'price', 'stock']));
        Queue::assertPushed(SendProductCreatedNotificationJob::class, 2);
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('product_variants', 2);
    }

    public function test_web_and_api_update_and_archive_share_business_rules(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $a = app(ProductService::class)->createProduct($this->payload('A'), $admin);
        $b = app(ProductService::class)->createProduct($this->payload('B'), $admin);
        $data = ['name' => 'Оновлена сукня', 'brand' => 'New', 'is_active' => true];
        $this->actingAs($admin)->put('/catalog/'.$a->id, $data)->assertRedirect();
        Sanctum::actingAs($admin);
        $this->patchJson('/api/v1/products/'.$b->id, $data)->assertOk()->assertJsonPath('data.name', $data['name']);
        $this->assertSame($a->fresh()->only(array_keys($data)), $b->fresh()->only(array_keys($data)));
        $this->delete('/catalog/'.$a->id)->assertRedirect();
        $this->deleteJson('/api/v1/products/'.$b->id)->assertNoContent();
        $this->assertFalse($a->fresh()->is_active);
        $this->assertFalse($b->fresh()->is_active);
        $this->assertDatabaseCount('product_variants', 2);
        Queue::assertPushed(SendProductCreatedNotificationJob::class, 2);
    }

    public function test_database_failure_rolls_back_product_and_all_variants_without_job(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $data = $this->payload('DUPLICATE');
        $data['variants'][] = $data['variants'][0];
        try {
            app(ProductService::class)->createProduct($data, $admin);
            $this->fail('Duplicate SKU must fail in the database.');
        } catch (QueryException) {
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('product_variants', 0);
        }
        Queue::assertNothingPushed();
    }

    public function test_job_waits_for_outer_commit(): void
    {
        Queue::fake();
        DB::transaction(function (): void {
            $product = app(ProductService::class)->createProduct($this->payload(), $this->admin());
            $this->assertTrue($product->exists);
            Queue::assertNothingPushed();
        });
        Queue::assertPushed(SendProductCreatedNotificationJob::class, 1);
    }

    public function test_outer_rollback_discards_registered_job(): void
    {
        Queue::fake();
        try {
            DB::transaction(function (): void {
                app(ProductService::class)->createProduct($this->payload(), $this->admin());
                throw new RuntimeException('Rollback outer transaction');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback outer transaction', $exception->getMessage());
        }
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
        Queue::assertNothingPushed();
    }

    public function test_job_handle_sends_real_notification_to_product_author(): void
    {
        Notification::fake();
        Queue::fake();
        $admin = $this->admin();
        $product = app(ProductService::class)->createProduct($this->payload(), $admin);
        $job = new SendProductCreatedNotificationJob($product->id);
        $job->handle();
        Notification::assertSentTo($admin, ProductCreatedNotification::class, function ($notification, $channels) use ($admin, $product): bool {
            $this->assertSame(['mail'], $channels);
            $this->assertSame(route('catalog.show', $product), $notification->toMail($admin)->actionUrl);

            return true;
        });
    }

    public function test_invalid_nested_data_and_foreign_keys_create_nothing(): void
    {
        Queue::fake();
        $data = $this->payload();
        $data['category_id'] = 999999;
        $data['variants'][0]['price'] = -1;
        Sanctum::actingAs($this->admin());
        $this->postJson('/api/v1/products', $data)->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'variants.0.price']);
        $this->post('/catalog', $data)->assertSessionHasErrors(['category_id', 'variants.0.price']);
        $this->assertDatabaseCount('products', 0);
        Queue::assertNothingPushed();
    }

    public function test_guests_customers_and_other_admin_cannot_modify_products(): void
    {
        Queue::fake();
        $this->postJson('/api/v1/products', [])->assertUnauthorized();
        $owner = $this->admin();
        $product = app(ProductService::class)->createProduct($this->payload(), $owner);
        Sanctum::actingAs(Customer::factory()->create());
        $this->postJson('/api/v1/products', [])->assertForbidden();
        Sanctum::actingAs($this->admin());
        $this->patchJson('/api/v1/products/'.$product->id, ['name' => 'Denied'])->assertForbidden();
        $this->deleteJson('/api/v1/products/'.$product->id)->assertForbidden();
        $this->put('/catalog/'.$product->id, ['name' => 'Denied'])->assertForbidden();
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_real_sanctum_bearer_token_can_create_product(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $token = $admin->createToken('lab9')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/products', $this->payload())->assertCreated()->assertJsonPath('data.owner_id', $admin->id);
        Queue::assertPushed(SendProductCreatedNotificationJob::class);
    }

    public function test_database_queue_persists_only_after_commit_and_worker_handles_job(): void
    {
        config(['queue.default' => 'database']);
        Notification::fake();
        $admin = $this->admin();
        DB::transaction(function () use ($admin): void {
            app(ProductService::class)->createProduct($this->payload(), $admin);
            $this->assertDatabaseCount('jobs', 0);
        });
        $this->assertDatabaseCount('jobs', 1);
        $this->artisan('queue:work', ['--once' => true, '--tries' => 1])->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        Notification::assertSentTo($admin, ProductCreatedNotification::class);
    }
}
