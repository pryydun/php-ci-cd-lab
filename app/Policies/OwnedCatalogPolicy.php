<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class OwnedCatalogPolicy extends StorePolicy
{
    public function viewAny(?User $user): bool
    {
        return $user === null || $this->active($user);
    }

    public function view(?User $user, Model $record): bool
    {
        return $this->viewAny($user) && ($record->is_active || $this->admin($user));
    }

    public function create(User $user): bool
    {
        return $this->admin($user);
    }

    public function update(User $user, Model $record): bool
    {
        // Pre-lab-8 records have no owner and remain administrable.
        return $this->admin($user) && ($user->role === 'superadmin' || $record->user_id === null || (int) $record->user_id === $user->id);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->update($user, $record);
    }
}
