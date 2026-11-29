<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAppUserAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! \App\Support\AppAuth::user($request)) {
            $request->session()->forget(['auth_app_user_id', 'auth_app_username', 'auth_app_role']);
            return redirect()->route('login.form');
        }

        return $next($request);
    }
}
