<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProductService
{
    public function query(array $filters = [], bool $includeArchived = false, bool $filterVariants = false): Builder
    {
        $query = Product::with(['category', 'variants'])->when(! $includeArchived, fn (Builder $q) => $q->where('is_active', true));
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (isset($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }
        $variantFilters = array_filter(Arr::only($filters, ['size', 'color', 'min_price', 'max_price']), fn ($v) => $v !== null && $v !== '');
        if ($variantFilters !== []) {
            $filter = function (Builder|Relation $q) use ($variantFilters): void {
                foreach ($variantFilters as $field => $value) {
                    match ($field) {
                        'min_price' => $q->where('price', '>=', $value),
                        'max_price' => $q->where('price', '<=', $value),
                        default => $q->where($field, $value),
                    };
                }
            };
            $query->whereHas('variants', $filter);
            if ($filterVariants) {
                $query->with(['variants' => $filter]);
            }
        }

        return $query;
    }

    public function getPaginatedList(array $filters = [], bool $includeArchived = false): LengthAwarePaginator
    {
        return $this->query($filters, $includeArchived)->latest('id')->paginate($filters['per_page'] ?? 10);
    }

    public function createProduct(array $data, User $author): Product
    {
        return DB::transaction(function () use ($data, $author): Product {
            $product = new Product(Arr::only($data, ['category_id', 'name', 'description', 'brand', 'is_active']));
            $product->user()->associate($author);
            $product->save();
            $variants = $data['variants'] ?? (isset($data['price']) ? [[
                'sku' => 'SKU-'.Str::uuid(), 'size' => 'One size', 'color' => 'Unspecified', 'price' => $data['price'], 'stock' => 0,
            ]] : []);
            $product->variants()->createMany($variants);
            // Register on the outermost transaction, including when called by another service.
            DB::afterCommit(fn () => SendProductCreatedNotificationJob::dispatch($product->id));

            return $product->refresh()->load(['category', 'variants']);
        });
    }

    public function updateProduct(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->update(Arr::only($data, ['category_id', 'name', 'description', 'brand', 'is_active']));

            return $product->refresh()->load(['category', 'variants']);
        });
    }

    public function deleteProduct(Product $product): void
    {
        DB::transaction(fn () => $product->update(['is_active' => false]));
    }

    public function calculateDiscountedPrice(float $price, float $discountPercent): float
    {
        if (! is_finite($price) || ! is_finite($discountPercent) || $price < 0 || $discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Ціна має бути невід’ємною, а знижка — від 0 до 100 відсотків.');
        }

        return round($price * (1 - $discountPercent / 100), 2);
    }
}
