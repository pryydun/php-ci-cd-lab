<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductVariantService
{
    public function query(bool $includeArchived = false): Builder
    {
        return ProductVariant::with('product.category')->when(! $includeArchived, fn (Builder $q) => $q->whereHas('product', fn (Builder $p) => $p->where('is_active', true)));
    }

    public function create(array $data): ProductVariant
    {
        return DB::transaction(fn () => ProductVariant::create($data)->load('product.category'));
    }

    public function update(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data): ProductVariant {
            $variant->update(array_diff_key($data, ['product_id' => true]));

            return $variant->refresh()->load('product.category');
        });
    }

    public function delete(ProductVariant $variant): void
    {
        DB::transaction(function () use ($variant): void {
            $variant = ProductVariant::lockForUpdate()->findOrFail($variant->id);
            if ($variant->orderItems()->exists() || $variant->cartItems()->exists()) {
                throw ValidationException::withMessages(['record' => 'SKU використовується в кошику або замовленні. Архівуйте товар для збереження історії.']);
            }
            $variant->delete();
        });
    }
}
