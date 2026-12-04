<?php

use App\Http\Middleware\CheckProductAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Реєстрація власного Middleware
        $middleware->alias([
            'product.access' => CheckProductAccess::class,
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/v1/*') || $request->expectsJson());
    })->create();
