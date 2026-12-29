<?php

namespace App\Support;

use App\Models\AppUser;
use App\Models\FaceLoginDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class FaceLogin
{
    public const COOKIE = 'face_login_device';

    public const DESCRIPTOR_SIZE = 128;

    /** @return array<string, list<string>> */
    public static function sampleRules(): array
    {
        return [
            // ثلاث لقطات من الكاميرا الحيّة، أو لقطة واحدة من كاميرا الهاتف على http.
            'samples' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'samples.*' => ['required', 'array', 'list', 'size:'.self::DESCRIPTOR_SIZE],
            'samples.*.*' => ['required', 'numeric', 'between:-1,1'],
        ];
    }

    /** الهاتف الموثوق الحالي، أو null إذا لم يُفعَّل أو تغيّرت كلمة المرور بعد التفعيل. */
    public static function device(Request $request): ?FaceLoginDevice
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || $token === '') {
            return null;
        }

        $device = FaceLoginDevice::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $token))
            ->where('created_at', '>', now()->subDays((int) config('face_login.device_days')))
            ->first();

        if (! $device?->user || ! hash_equals($device->credential_hash, self::credentialHash($device->user))) {
            return null;
        }

        return $device;
    }

    /** @param list<list<float|int|string>> $samples */
    public static function enroll(Request $request, AppUser $user, array $samples): void
    {
        self::forget($request);

        $token = Str::random(64);

        FaceLoginDevice::query()->create([
            'app_user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'credential_hash' => self::credentialHash($user),
            'descriptor' => self::average($samples),
        ]);

        Cookie::queue(Cookie::make(
            self::COOKIE,
            $token,
            (int) config('face_login.device_days') * 1440,
            httpOnly: true,
        ));
    }

    /** يلغي ارتباط المتصفح الحالي أياً كان صاحبه. */
    public static function forget(Request $request): void
    {
        $token = $request->cookie(self::COOKIE);

        if (is_string($token) && $token !== '') {
            FaceLoginDevice::query()->where('token_hash', hash('sha256', $token))->delete();
        }

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** @param list<list<float|int|string>> $samples */
    public static function matches(FaceLoginDevice $device, array $samples): bool
    {
        return self::consistent($samples)
            && self::distance($device->descriptor, self::average($samples)) <= (float) config('face_login.threshold');
    }

    /**
     * هل اللقطات كلها لوجه واحد؟
     *
     * @param  list<list<float|int|string>>  $samples
     */
    public static function consistent(array $samples): bool
    {
        $average = self::average($samples);

        foreach ($samples as $sample) {
            // وصف الوجه الحقيقي طوله قريب من 1.4؛ هذا يرفض المصفوفات الفارغة من المعنى.
            $length = self::distance($sample, array_fill(0, self::DESCRIPTOR_SIZE, 0));

            if ($length < 1 || $length > 2 || self::distance($sample, $average) > (float) config('face_login.threshold')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<list<float|int|string>>  $samples
     * @return list<float>
     */
    private static function average(array $samples): array
    {
        $count = count($samples);

        return array_map(
            fn (int $i): float => round(array_sum(array_column($samples, $i)) / $count, 6),
            range(0, self::DESCRIPTOR_SIZE - 1)
        );
    }

    private static function distance(array $a, array $b): float
    {
        $sum = 0.0;

        for ($i = 0; $i < self::DESCRIPTOR_SIZE; $i++) {
            $sum += ((float) $a[$i] - (float) $b[$i]) ** 2;
        }

        return sqrt($sum);
    }

    private static function credentialHash(AppUser $user): string
    {
        return hash('sha256', (string) $user->password);
    }
}
