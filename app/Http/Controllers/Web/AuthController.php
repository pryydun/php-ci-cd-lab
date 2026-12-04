<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use App\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly CustomerService $customers, private readonly AuthService $authService) {}

    public function token(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('auth.login');
        }

        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    public function register(RegisterRequest $request)
    {
        $customer = $this->customers->create($request->validated());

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

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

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
