<?php

namespace App\Policies;

use App\Models\Cart;
use App\Models\User;

class CartPolicy extends StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->active($user);
    }

    public function view(User $user, Cart $record): bool
    {
        return $this->owner($user, $record->customer_id);
    }

    public function create(User $user): bool
    {
        return $this->active($user);
    }

    public function update(User $user, Cart $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Cart $record): bool
    {
        return $this->view($user, $record);
    }
}
