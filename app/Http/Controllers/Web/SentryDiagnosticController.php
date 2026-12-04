<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Sentry\State\Scope;

class SentryDiagnosticController extends Controller
{
    public function __invoke(Request $request): never
    {
        abort_unless(app()->isLocal(), 404);
        $user = $request->user();
        // Only synthetic local accounts may attach their identity to the demo event.
        abort_unless($user?->is_active && str_ends_with($user->email, '@example.test'), 403);
        \Sentry\configureScope(function (Scope $scope) use ($user): void {
            $scope->setUser(['id' => (string) $user->id, 'email' => $user->email]);
            $scope->setTag('lab', '9');
        });
        Log::channel('sentry_logs')->info('Lab 9 local diagnostic requested');
        throw new RuntimeException('Тестовий виняток Sentry — лабораторна робота №9');
    }
}
