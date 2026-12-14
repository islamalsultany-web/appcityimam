<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_sends_baseline_security_headers(): void
    {
        $response = $this->get(route('login.form'));

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertTrue($response->headers->has('Content-Security-Policy'));
    }

    public function test_failed_login_is_audited_without_storing_the_password(): void
    {
        $this->post(route('login.submit'), [
            'username' => 'unknown-user',
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('username');

        $log = AuditLog::query()->where('action', 'auth.login.failed')->first();
        $this->assertNotNull($log);
        $this->assertSame('unknown-user', $log->meta['login_id'] ?? null);
        $this->assertStringNotContainsString('not-the-password', json_encode($log->meta, JSON_UNESCAPED_UNICODE));
    }

    public function test_login_rejects_oversized_input(): void
    {
        $this->post(route('login.submit'), [
            'username' => str_repeat('a', 300),
            'password' => str_repeat('b', 300),
        ])->assertSessionHasErrors(['username', 'password']);

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_guests_cannot_read_the_security_log(): void
    {
        $this->get(route('security.audit-logs'))->assertRedirect(route('login.form'));
    }

    public function test_followup_view_is_written_to_the_security_log(): void
    {
        Http::fake(['*' => Http::response(['employee' => ['full_name' => 'اختبار'], 'sections' => []])]);
        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'password' => Hash::make('SecurePass#2026'),
            'must_change_credentials' => false,
        ]);

        $this->actingAs($user)->get(route('finance.followup'))->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'portal.followup.view',
            'actor_user_id' => $user->id,
        ]);
    }

    public function test_portal_api_tokens_are_not_hardcoded_in_config_defaults(): void
    {
        $portalSource = file_get_contents(base_path('config/portal.php'));
        $this->assertIsString($portalSource);
        $this->assertStringNotContainsString("env('PORTAL_HR_API_TOKEN', '", $portalSource);
        $this->assertStringNotContainsString("env('PORTAL_FINANCE_API_TOKEN', '", $portalSource);
        $this->assertStringNotContainsString("env('PORTAL_ASSETS_API_TOKEN', '", $portalSource);
    }

    public function test_robots_txt_disallows_crawling_the_portal(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertSee("Disallow: /\n", false);
    }

    public function test_oversized_followup_query_is_rejected_without_calling_upstream(): void
    {
        Http::fake();
        $user = AppUser::factory()->create([
            'role' => 'admin',
            'employee_number' => '10001',
            'password' => Hash::make('SecurePass#2026'),
            'must_change_credentials' => false,
        ]);

        $this->actingAs($user)
            ->get(route('hr.followup', ['q' => str_repeat('9', 200)]))
            ->assertOk()
            ->assertSee('نص البحث طويل جداً');

        Http::assertNothingSent();
    }
}
