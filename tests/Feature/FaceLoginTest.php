<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AuditLog;
use App\Models\FaceLoginDevice;
use App\Support\FaceLogin;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaceLoginTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SecurePass#2026';

    public function test_enrolled_phone_logs_in_by_face_and_password_login_still_works(): void
    {
        $user = $this->user();
        $token = $this->enroll($user);

        $this->withCookie(FaceLogin::COOKIE, $token)->get(route('login.form'))->assertOk()->assertSee('data-ready="1"', false);
        $this->faceLogin($token, $this->face(1, 0.01))->assertOk()->assertJson(['redirect' => route('home')]);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('face', AuditLog::query()->where('action', 'auth.login.success')->firstOrFail()->meta['method']);

        $this->signOut();
        $this->post(route('login.submit'), ['username' => $user->username, 'password' => self::PASSWORD])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_single_photo_from_the_phone_camera_works_on_http(): void
    {
        $user = $this->user();
        $token = $this->enroll($user);

        $this->faceLogin($token, [$this->face(2)[0]])->assertStatus(422);
        $this->assertGuest();
        $this->faceLogin($token, [$this->face(1, 0.01)[0]])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_another_face_is_rejected_audited_and_rate_limited(): void
    {
        $token = $this->enroll($this->user());

        for ($i = 0; $i < 5; $i++) {
            $this->faceLogin($token, $this->face(2))->assertStatus(422);
        }

        $this->assertGuest();
        $this->assertSame(5, AuditLog::query()->where('action', 'auth.login.failed')->count());
        $this->faceLogin($token, $this->face(1))->assertStatus(429);
        $this->assertGuest();
    }

    public function test_the_right_face_from_an_unknown_phone_is_rejected(): void
    {
        $this->enroll($this->user());

        $this->postJson(route('login.face'), ['samples' => $this->face(1)])->assertForbidden();
        $this->faceLogin('forged-token', $this->face(1))->assertForbidden();
        $this->assertGuest();
        $this->get(route('login.form'))->assertSee('data-ready="0"', false);
    }

    public function test_changing_the_password_disables_face_login(): void
    {
        $user = $this->user();
        $token = $this->enroll($user);
        AppUser::query()->whereKey($user->id)->update(['password' => Hash::make('Another#2027')]);

        $this->faceLogin($token, $this->face(1))->assertForbidden();
        $this->assertGuest();
    }

    public function test_enrolment_needs_a_session_the_password_and_valid_samples(): void
    {
        $this->post(route('user.face.store'), [])->assertRedirect(route('login.form'));

        $user = $this->user();
        $this->actingAs($user);
        $this->postJson(route('user.face.store'), ['samples' => $this->face(1), 'current_password' => 'wrong'])->assertStatus(422);
        $this->postJson(route('user.face.store'), ['samples' => [[1, 2]], 'current_password' => self::PASSWORD])->assertStatus(422);
        $zeros = array_fill(0, 3, array_fill(0, 128, 0));
        $this->postJson(route('user.face.store'), ['samples' => $zeros, 'current_password' => self::PASSWORD])->assertStatus(422);
        $mixed = [$this->face(1)[0], $this->face(2)[0], $this->face(3)[0]];
        $this->postJson(route('user.face.store'), ['samples' => $mixed, 'current_password' => self::PASSWORD])->assertStatus(422);
        $this->assertSame(0, FaceLoginDevice::query()->count());
    }

    public function test_descriptor_is_encrypted_and_disabling_removes_every_phone(): void
    {
        $user = $this->user();
        $token = $this->enroll($user);
        $this->enroll($user);
        $this->assertSame(2, FaceLoginDevice::query()->count());
        $this->assertStringNotContainsString('[', (string) DB::table('face_login_devices')->value('descriptor'));

        $this->actingAs($user)->delete(route('user.face.destroy'))->assertRedirect(route('user.face.show'));
        $this->assertSame(0, FaceLoginDevice::query()->count());

        $this->signOut();
        $this->faceLogin($token, $this->face(1))->assertForbidden();
    }

    public function test_deleting_the_user_deletes_the_face_data(): void
    {
        $user = $this->user();
        $this->enroll($user);
        AppUser::query()->whereKey($user->id)->delete();
        $this->assertSame(0, FaceLoginDevice::query()->count());
    }

    public function test_admin_two_factor_still_applies_after_face_login(): void
    {
        $admin = $this->user(['role' => 'admin', 'two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()]);
        $token = $this->enroll($admin);
        config(['security.admin_two_factor.enabled' => true]);

        $this->faceLogin($token, $this->face(1))->assertJson(['redirect' => route('user.two-factor.verify')]);
        $this->get(route('home'))->assertRedirect(route('user.two-factor.verify'));
    }

    public function test_camera_is_allowed_for_this_site_only(): void
    {
        $this->assertStringContainsString('camera=(self)', (string) $this->get(route('login.form'))->headers->get('Permissions-Policy'));
    }

    private function user(array $attributes = []): AppUser
    {
        return AppUser::factory()->create($attributes + [
            'role' => 'asker', 'username' => 'face-user', 'password' => Hash::make(self::PASSWORD), 'must_change_credentials' => false,
        ]);
    }

    private function enroll(AppUser $user): string
    {
        $response = $this->actingAs($user)
            ->postJson(route('user.face.store'), ['samples' => $this->face(1), 'current_password' => self::PASSWORD])
            ->assertOk();
        $cookie = $response->getCookie(FaceLogin::COOKIE);
        $this->assertTrue($cookie->isHttpOnly());
        $this->signOut();

        return $cookie->getValue();
    }

    private function signOut(): void
    {
        Auth::logout();
        $this->flushSession();
    }

    private function faceLogin(string $token, array $samples)
    {
        return $this->withCredentials()->withCookie(FaceLogin::COOKIE, $token)->postJson(route('login.face'), ['samples' => $samples]);
    }

    /** ثلاث لقطات متقاربة لوجه افتراضي طول وصفه 1.4. */
    private function face(int $person, float $noise = 0.0): array
    {
        mt_srand($person);
        $base = array_map(fn () => mt_rand(-1000, 1000) / 1000, range(1, 128));
        $length = sqrt(array_sum(array_map(fn ($v) => $v ** 2, $base)));
        $base = array_map(fn ($v) => $v * 1.4 / $length, $base);

        return array_map(
            fn (int $shot) => array_map(fn ($v, $i) => round($v + $noise * (($i + $shot) % 2 ? 1 : -1), 6), $base, array_keys($base)),
            [0, 1, 2]
        );
    }
}
