<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy extends StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->active($user);
    }

    public function view(User $user, Order $record): bool
    {
        return $this->owner($user, $record->customer_id);
    }

    public function create(User $user): bool
    {
        return $this->active($user);
    }

    public function update(User $user, Order $record): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Order $record): bool
    {
        return $this->admin($user);
    }
}
