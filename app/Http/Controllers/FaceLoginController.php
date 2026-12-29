<?php

namespace App\Http\Controllers;

use App\Support\AppAuth;
use App\Support\AppLogin;
use App\Support\AuditLogger;
use App\Support\FaceLogin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class FaceLoginController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $device = FaceLogin::device($request);

        if (! $device) {
            return response()->json([
                'message' => 'بصمة الوجه غير مفعّلة على هذا الهاتف. ادخل بكلمة المرور ثم فعّلها من جديد.',
            ], 403);
        }

        $key = 'face-login:'.$device->app_user_id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->tooMany($key);
        }

        $samples = $request->validate(FaceLogin::sampleRules())['samples'];

        if (! FaceLogin::matches($device, $samples)) {
            RateLimiter::hit($key, 300);
            AuditLogger::security($request, 'auth.login.failed', [
                'login_id' => $device->user->username,
                'method' => 'face',
            ]);

            return response()->json([
                'message' => 'لم نتعرّف على وجهك. حاول في إضاءة أفضل أو ادخل بكلمة المرور.',
            ], 422);
        }

        RateLimiter::clear($key);
        $device->update(['last_used_at' => now()]);

        return response()->json([
            'redirect' => AppLogin::complete($request, $device->user, ['method' => 'face'])->getTargetUrl(),
        ]);
    }

    public function show(Request $request): View
    {
        $user = AppAuth::user($request);

        return view('auth.face-setup', [
            'user' => $user,
            'enabled' => FaceLogin::device($request)?->app_user_id === $user->id,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = AppAuth::user($request);
        $key = 'face-enroll:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->tooMany($key);
        }

        $data = $request->validate(FaceLogin::sampleRules() + [
            'current_password' => ['required', 'string', 'max:255'],
        ]);

        if (! Hash::check($data['current_password'], (string) $user->password)) {
            RateLimiter::hit($key, 300);

            return response()->json(['message' => 'كلمة المرور الحالية غير صحيحة.'], 422);
        }

        if (! FaceLogin::consistent($data['samples'])) {
            return response()->json(['message' => 'لم تكن اللقطات واضحة. أعد المحاولة في إضاءة أفضل.'], 422);
        }

        RateLimiter::clear($key);
        FaceLogin::enroll($request, $user, $data['samples']);
        AuditLogger::security($request, 'auth.face.enabled', ['username' => $user->username]);
        $request->session()->flash('success', 'تم تفعيل الدخول ببصمة الوجه على هذا الهاتف.');

        return response()->json(['redirect' => route('user.face.show')]);
    }

    /** يلغي بصمة الوجه من كل هواتف المستخدم، لتغطية حالة ضياع الهاتف. */
    public function destroy(Request $request): RedirectResponse
    {
        $user = AppAuth::user($request);

        FaceLogin::forget($request);
        $user->faceLoginDevices()->delete();
        AuditLogger::security($request, 'auth.face.disabled', ['username' => $user->username]);

        return redirect()->route('user.face.show')->with('success', 'تم إلغاء الدخول ببصمة الوجه من جميع هواتفك.');
    }

    private function tooMany(string $key): JsonResponse
    {
        return response()->json([
            'message' => 'محاولات كثيرة. أعد المحاولة بعد '.RateLimiter::availableIn($key).' ثانية أو ادخل بكلمة المرور.',
        ], 429);
    }
}
