<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy extends StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->admin($user);
    }

    public function view(User $user, Customer $record): bool
    {
        return $this->owner($user, $record->id);
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Customer $record): bool
    {
        return $this->admin($user);
    }

    public function delete(User $user, Customer $record): bool
    {
        return $this->admin($user);
    }
}
