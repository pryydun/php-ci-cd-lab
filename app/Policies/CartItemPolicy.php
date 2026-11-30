<?php

namespace App\Policies;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;

class CartItemPolicy extends StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->active($user);
    }

    public function view(User $user, CartItem $record): bool
    {
        return $record->cart !== null && (new CartPolicy)->view($user, $record->cart);
    }

    public function create(User $user, ?Cart $cart = null): bool
    {
        return $this->active($user) && ($cart === null || (new CartPolicy)->update($user, $cart));
    }

    public function update(User $user, CartItem $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, CartItem $record): bool
    {
        return $this->view($user, $record);
    }
}
