<?php

namespace App\Support;

use App\Models\AppUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AppLogin
{
    /**
     * يفتح الجلسة بعد التحقق من الهوية (كلمة مرور أو وجه) ويحدد الصفحة التالية.
     *
     * @param  array<string, mixed>  $auditMeta
     */
    public static function complete(Request $request, AppUser $user, array $auditMeta = []): RedirectResponse
    {
        $request->session()->regenerate();
        Auth::login($user);
        $request->session()->put('auth_app_user_id', $user->id);
        $request->session()->put('auth_app_username', $user->username);
        $request->session()->put('auth_app_role', $user->role);
        AuditLogger::security($request, 'auth.login.success', [
            'user_id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
        ] + $auditMeta);

        if (EmployeeCredentialSecurity::mustChangeCredentials($user)) {
            return redirect()
                ->route('user.credentials.setup')
                ->with('warning', EmployeeCredentialSecurity::warningMessage());
        }

        if (AdminTwoFactor::appliesTo($user)) {
            AdminTwoFactor::clearSession($request);

            if (! AdminTwoFactor::isConfigured($user)) {
                return redirect()
                    ->route('user.two-factor.setup')
                    ->with('warning', 'يجب تفعيل المصادقة الثنائية (2FA) لحساب مدير النظام.');
            }

            return redirect()->route('user.two-factor.verify');
        }

        return redirect()->route('home');
    }
}
