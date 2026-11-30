<?php

namespace App\Policies;

use App\Models\OrderItem;
use App\Models\User;

class OrderItemPolicy extends StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->active($user);
    }

    public function view(User $user, OrderItem $record): bool
    {
        return $record->order !== null && (new OrderPolicy)->view($user, $record->order);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, OrderItem $record): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, OrderItem $record): bool
    {
        return $this->admin($user);
    }
}
