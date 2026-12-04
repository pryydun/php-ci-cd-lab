<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function authenticate(array $data): User
    {
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Неправильні облікові дані.']);
        }

        return $user;
    }

    public function issueToken(User $user): string
    {
        return User::findOrFail($user->id)->createToken('api-token')->plainTextToken;
    }
}
