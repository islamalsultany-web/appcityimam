<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_permissions_form_saves_multiple_scopes_and_can_revoke_them(): void
    {
        config(['security.admin_two_factor.enabled' => false]);
        $admin = AppUser::factory()->create(['role' => 'admin', 'must_change_credentials' => false]);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $member = AppUser::factory()->create(['division' => 'D1', 'unit' => 'U1']);
        AppUser::factory()->create(['division' => 'D2', 'unit' => 'U2']);
        $unit = json_encode(['D1', 'U1'], JSON_UNESCAPED_UNICODE);
        $this->actingAs($admin)->get(route('permissions.members.edit', $member))->assertOk()
            ->assertSee('official-reports.access')->assertSee('report_scopes[divisions][]', false);
        $this->put(route('permissions.members.update', $member), [
            'permissions' => ['official-reports.access'],
            'report_scopes' => ['divisions' => ['D1', 'D2'], 'units' => [$unit]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['D1', 'D2'], $member->fresh()->report_scopes['divisions']);
        $this->assertSame([$unit], $member->fresh()->report_scopes['units']);
        $this->assertTrue($member->fresh()->hasPermissionTo('official-reports.access'));
        $this->put(route('permissions.members.update', $member), [
            'report_scopes' => ['divisions' => ['unknown']],
        ])->assertSessionHasErrors('report_scopes.divisions.0');
        $this->put(route('permissions.members.update', $member), [])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([], $member->fresh()->report_scopes);
        $this->assertFalse($member->fresh()->hasPermissionTo('official-reports.access'));
    }
}
