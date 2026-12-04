<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use OpenApi\Attributes as OA;

#[OA\Info(version: '1.0.0', title: 'Інтернет-магазин одягу — API', description: 'Лабораторна №9. Спільний сервісний шар Web/API; каталогом керує адміністратор, покупець має доступ до власного кошика та замовлень.')]
#[OA\Server(url: '/api/v1', description: 'Поточний сервер')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', description: 'Персональний токен Laravel Sanctum (не JWT). Вставте лише значення токена.')]
abstract class Controller
{
    use AuthorizesRequests;
}
