<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $password = ['required', 'string', 'min:8', 'max:255'];
        if ($this->routeIs('api.*') || $this->exists('password_confirmation')) {
            $password[] = 'confirmed';
        }

        return ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => $password, 'phone' => ['nullable', 'string', 'max:30']];
    }
}
