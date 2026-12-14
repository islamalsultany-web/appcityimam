<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAppUserAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = \App\Support\AppAuth::user($request);

        if (! $user) {
            $request->session()->forget(['auth_app_user_id', 'auth_app_username', 'auth_app_role']);
            return redirect()->route('login.form');
        }

        $user = \App\Support\AdminRoleGuard::ensureFullAccess($user);
        if ((string) $request->session()->get('auth_app_role') !== (string) $user->role) {
            $request->session()->put('auth_app_role', $user->role);
        }

        return $next($request);
    }
}
