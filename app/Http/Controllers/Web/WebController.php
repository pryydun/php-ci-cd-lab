<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class WebController extends Controller
{
    protected function admin(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->role === 'admin', 403);
    }

    protected function owner(Request $request, int $customerId): void
    {
        abort_unless($request->user()?->is_active && ($request->user()->role === 'admin'
            || ($request->user()->role === 'customer' && $request->user()->id === $customerId)), 403);
    }
}
