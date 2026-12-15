<?php

namespace Tests\Unit;

use App\Models\AppUser;
use App\Support\PortalFollowupQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PortalFollowupQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_ignores_query_parameter(): void
    {
        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);
        $request = Request::create('/hr/followup', 'GET', ['q' => '99999']);

        $resolved = PortalFollowupQuery::resolve($request, $user);

        $this->assertFalse($resolved['can_search']);
        $this->assertSame('33823', $resolved['query']);
        $this->assertNull($resolved['error']);
    }

    public function test_admin_may_search_freely_within_length_limit(): void
    {
        $user = AppUser::factory()->create([
            'role' => 'admin',
            'employee_number' => '10001',
            'must_change_credentials' => false,
        ]);
        $request = Request::create('/hr/followup', 'GET', ['q' => 'أحمد']);

        $resolved = PortalFollowupQuery::resolve($request, $user);

        $this->assertTrue($resolved['can_search']);
        $this->assertSame('أحمد', $resolved['query']);
        $this->assertNull($resolved['error']);
    }

    public function test_api_configured_requires_url_and_token(): void
    {
        $this->assertFalse(PortalFollowupQuery::apiConfigured('', 'token'));
        $this->assertFalse(PortalFollowupQuery::apiConfigured('http://hr.test', ''));
        $this->assertTrue(PortalFollowupQuery::apiConfigured('http://hr.test', 'token'));
    }
}
