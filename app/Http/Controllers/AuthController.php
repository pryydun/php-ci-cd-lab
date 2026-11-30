<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function token(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('auth.login');
        }

        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    public function register(Request $request)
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

        if (! $request->expectsJson()) {
            return redirect()->route('home')->with('success', 'Реєстрацію завершено.');
        }

        return response()->json([
            'status' => 'registered',
            'data' => $customer->refresh(),
            'csrf_token' => csrf_token(),
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(array_merge(
            $validated,
            ['is_active' => true]
        ))) {
            if (! $request->expectsJson()) {
                throw ValidationException::withMessages(['email' => 'Неправильні облікові дані.']);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Неправильні облікові дані',
            ], 401);
        }

        $request->session()->regenerate();

        if (! $request->expectsJson()) {
            return redirect()->intended(route('home'))->with('success', 'Ви увійшли до системи.');
        }

        return response()->json([
            'status' => 'success',
            'data' => $request->user(),
            'csrf_token' => csrf_token(),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (! $request->expectsJson()) {
            return redirect()->route('home')->with('success', 'Ви вийшли із системи.');
        }

        return response()->json([
            'status' => 'logged_out',
            'csrf_token' => csrf_token(),
        ]);
    }
}
