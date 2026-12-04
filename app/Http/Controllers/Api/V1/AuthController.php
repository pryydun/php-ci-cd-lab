<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(private readonly CustomerService $customers, private readonly AuthService $authService) {}

    #[OA\Post(
        path: '/register',
        summary: 'Реєстрація покупця',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/RegisterInput')),
        responses: [
            new OA\Response(response: 201, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 429, description: 'Забагато спроб; повторіть пізніше', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function register(RegisterRequest $request)
    {
        $user = $this->customers->create($request->validated());

        return $this->token($user, 201);
    }

    #[OA\Post(
        path: '/login',
        summary: 'Вхід та отримання токена',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/LoginInput')),
        responses: [
            new OA\Response(response: 200, description: 'Успішно', content: new OA\JsonContent(ref: '#/components/schemas/AuthResponse')),
            new OA\Response(response: 422, description: 'Помилка валідації', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 429, description: 'Забагато спроб; повторіть пізніше', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        return $this->token($this->authService->authenticate($request->validated()));
    }

    #[OA\Post(
        path: '/logout',
        summary: 'Відкликати поточний токен',
        tags: ['Auth'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 204, description: 'Виконано; без тіла відповіді'),
            new OA\Response(response: 401, description: 'Потрібен Bearer-токен', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
            new OA\Response(response: 403, description: 'Недостатньо прав або чужий запис', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
        ]
    )]
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function token(User $user, int $status = 200)
    {
        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role']),
            'token' => $this->authService->issueToken($user),
            'token_type' => 'Bearer',
        ], $status);
    }
}
