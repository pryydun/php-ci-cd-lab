<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class WebAuthController extends AuthController
{
    public function register(Request $request)
    {
        // Older JSON clients did not send confirmation; the Blade form always does.
        if ($request->exists('password_confirmation')) {
            $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);
        }

        return parent::register($request);
    }
}
