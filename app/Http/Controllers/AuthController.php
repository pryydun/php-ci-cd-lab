<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function token(): JsonResponse
    {
        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string'],
        ]);

        $customer = Customer::create(array_merge(
            $validated,
            [
                'registered_at' => now(),
                'is_active' => true,
            ]
        ));

        Auth::login($customer);

        $request->session()->regenerate();

        return response()->json([
            'status' => 'registered',
            'data' => $customer->refresh(),
            'csrf_token' => csrf_token(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(array_merge(
            $validated,
            ['is_active' => true]
        ))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Неправильні облікові дані',
            ], 401);
        }

        $request->session()->regenerate();

        return response()->json([
            'status' => 'success',
            'data' => $request->user(),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'status' => 'logged_out',
            'csrf_token' => csrf_token(),
        ]);
    }
}
