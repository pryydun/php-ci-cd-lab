<?php

namespace App\Policies;

use App\Models\User;

abstract class StorePolicy
{
    protected function active(?User $user): bool
    {
        return $user !== null && $user->is_active && in_array($user->role, ['admin', 'customer'], true);
    }

    protected function admin(?User $user): bool
    {
        return $this->active($user) && $user->role === 'admin';
    }

    protected function owner(User $user, ?int $customerId): bool
    {
        return $this->active($user) && ($this->admin($user) || $user->id === $customerId);
    }
}
