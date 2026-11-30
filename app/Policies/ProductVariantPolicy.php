<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

class ProductVariantPolicy extends StorePolicy
{
    public function viewAny(?User $user): bool
    {
        return $user === null || $this->active($user);
    }

    public function view(?User $user, ProductVariant $record): bool
    {
        return $record->product !== null && (new ProductPolicy)->view($user, $record->product);
    }

    public function create(User $user, ?Product $product = null): bool
    {
        return $this->admin($user) && ($product === null || (new ProductPolicy)->update($user, $product));
    }

    public function update(User $user, ProductVariant $record): bool
    {
        return $record->product !== null && (new ProductPolicy)->update($user, $record->product);
    }

    public function delete(User $user, ProductVariant $record): bool
    {
        return $this->update($user, $record);
    }
}
