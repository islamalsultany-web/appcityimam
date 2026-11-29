<?php
namespace Tests\Feature;

use App\Models\{AppUser, ReportDivision, ReportUnit};
use App\Support\ReportAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportOrganizationTest extends TestCase
{
    use RefreshDatabase;

    private function login(array $permissions = []): AppUser
    {
        $user = AppUser::factory()->create(['role' => 'asker', 'must_change_credentials' => false]);
        $user->givePermissionTo($permissions);
        $this->actingAs($user);
        return $user;
    }

    public function test_pages_and_actions_require_their_permissions(): void
    {
        $this->get(route('report-organization.divisions.index'))->assertRedirect(route('login.form'));
        $user = $this->login(['report-organization.divisions.view']);
        $this->get(route('report-organization.divisions.index'))->assertOk()->assertSee('الشعب');
        $this->get(route('report-organization.units.index'))->assertForbidden();
        $this->post(route('report-organization.divisions.store'), ['name' => 'D'])->assertForbidden();
        $division = ReportDivision::create(['name' => 'D']);
        $unit = ReportUnit::create(['name' => 'U', 'report_division_id' => $division->id]);
        foreach (['divisions' => $division, 'units' => $unit] as $kind => $row) {
            $this->put(route("report-organization.$kind.update", $row), ['name' => 'new'])->assertForbidden();
            $this->delete(route("report-organization.$kind.destroy", $row))->assertForbidden();
        }
        $user->givePermissionTo('report-organization.units.view');
        $this->get(route('report-organization.units.index'))->assertOk()->assertSee('D')->assertSee('U');
    }

    public function test_create_update_delete_and_scope_options(): void
    {
        $permissions = [];
        foreach (['divisions', 'units'] as $kind) foreach (['view', 'create', 'update', 'delete'] as $action) $permissions[] = "report-organization.$kind.$action";
        $this->login($permissions);
        $this->post(route('report-organization.divisions.store'), ['name' => ' D1 '])->assertSessionHasNoErrors();
        $division = ReportDivision::where('name', 'D1')->firstOrFail();
        $this->post(route('report-organization.divisions.store'), ['name' => 'D1'])->assertSessionHasErrors('name');
        $this->post(route('report-organization.units.store'), ['name' => 'U', 'report_division_id' => 99999])->assertSessionHasErrors('report_division_id');
        $this->post(route('report-organization.units.store'), ['name' => 'U1', 'report_division_id' => $division->id])->assertSessionHasNoErrors();
        $unit = ReportUnit::firstOrFail();
        $this->post(route('report-organization.units.store'), ['name' => 'U1', 'report_division_id' => $division->id])->assertSessionHasErrors('name');
        $this->assertContains('D1', ReportAccess::options()['divisions']);
        $this->assertArrayHasKey(json_encode(['D1', 'U1']), ReportAccess::options()['units']);
        $this->delete(route('report-organization.divisions.destroy', $division))->assertSessionHasErrors('name');
        $this->put(route('report-organization.units.update', $unit), ['name' => 'U2'])->assertSessionHasNoErrors();
        $this->assertSame('U2', $unit->fresh()->name);
        $this->put(route('report-organization.divisions.update', $division), ['name' => 'D2'])->assertSessionHasNoErrors();
        $this->assertSame('D2', $division->fresh()->name);
        $this->delete(route('report-organization.units.destroy', $unit))->assertSessionHasNoErrors();
        $this->delete(route('report-organization.divisions.destroy', $division))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('report_units', 0);
        $this->assertDatabaseCount('report_divisions', 0);
    }

    public function test_used_names_and_assigned_scopes_cannot_be_deleted_or_renamed(): void
    {
        $user = $this->login(['report-organization.divisions.delete', 'report-organization.units.delete', 'report-organization.units.update']);
        $division = ReportDivision::create(['name' => 'D']);
        $unit = ReportUnit::create(['name' => 'U', 'report_division_id' => $division->id]);
        $user->report_scopes = ['units' => [json_encode(['D', 'U'])]];
        $user->save();
        $this->delete(route('report-organization.units.destroy', $unit))->assertSessionHasErrors('name');
        $this->put(route('report-organization.units.update', $unit), ['name' => 'renamed'])->assertSessionHasErrors('name');
        $user->report_scopes = []; $user->division = 'D'; $user->unit = 'U'; $user->save();
        $this->delete(route('report-organization.units.destroy', $unit))->assertSessionHasErrors('name');
        $this->delete(route('report-organization.divisions.destroy', $division))->assertSessionHasErrors('name');
        $this->assertDatabaseHas('report_units', ['name' => 'U']);
    }
}
