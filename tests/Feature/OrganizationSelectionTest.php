<?php

namespace Tests\Feature;

use App\Models\{AppUser, OfficialReport, ReportDivision, ReportUnit};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_pages_work_before_organization_tables_are_created(): void
    {
        $this->setupOrganization();
        \Illuminate\Support\Facades\Schema::drop('report_units');
        \Illuminate\Support\Facades\Schema::drop('report_divisions');
        foreach (['users.index', 'users.create'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('D1');
        }
        $this->get(route('users.edit', AppUser::firstOrFail()))->assertOk()->assertSee('U1');
        $options = \App\Support\ReportAccess::options();
        $this->assertContains('D1', $options['divisions']);
        $this->assertArrayHasKey(json_encode(['D1', 'U1']), $options['units']);
    }

    public function test_user_pages_work_with_older_report_schema(): void
    {
        $this->setupOrganization();
        \Illuminate\Support\Facades\Schema::table('official_reports', fn ($table) => $table->dropColumn('unit'));
        $this->get(route('users.index'))->assertOk()->assertSee('D1');
        \Illuminate\Support\Facades\Schema::drop('official_reports');
        $this->get(route('users.create'))->assertOk()->assertSee('U1');
    }

    private function setupOrganization(): AppUser
    {
        config(['security.admin_two_factor.enabled' => false]);
        foreach (['D1' => 'U1', 'D2' => 'U2'] as $division => $unit) {
            $parent = ReportDivision::create(['name' => $division]);
            ReportUnit::create(['report_division_id' => $parent->id, 'name' => $unit]);
        }
        $admin = AppUser::factory()->create(['role' => 'admin', 'division' => 'D1', 'unit' => 'U1', 'must_change_credentials' => false]);
        $this->actingAs($admin);
        return $admin;
    }

    private function userPayload(): array
    {
        return ['username' => 'organization-member', 'password' => 'StrongPass#2026', 'password_confirmation' => 'StrongPass#2026', 'role' => 'asker', 'division' => 'D1', 'unit' => 'U1'];
    }

    private function reportPayload(): array
    {
        return ['title' => 'Report', 'division' => 'D2', 'unit' => 'U2', 'frequency' => 'daily', 'starts_on' => '2026-11-29', 'ends_on' => '2026-11-29',
            'content' => ['theme' => 'heritage', 'accent' => '#176354', 'font' => 'cairo', 'chart' => 'none', 'number' => '',
                'prepared_on' => '2026-11-29', 'author' => 'Author', 'manager' => '', 'attachments' => '', 'metrics' => [],
                'sections' => [['title' => 'Work', 'enabled' => true, 'body' => 'Completed work', 'columns' => [], 'rows' => []]]]];
    }

    public function test_user_forms_save_and_restore_organization_and_reject_unrelated_unit(): void
    {
        $this->setupOrganization();
        $this->get(route('users.create'))->assertOk()->assertSee('<select id="division" name="division">', false)->assertSee('js/user-organization.js');
        $this->post(route('users.store'), $this->userPayload())->assertSessionHasNoErrors()->assertRedirect();
        $member = AppUser::where('username', 'organization-member')->firstOrFail();
        $this->assertSame('D1', $member->division);
        $this->assertSame('U1', $member->unit);
        $this->get(route('users.edit', $member))->assertOk()->assertSee('value="D1" selected', false)->assertSee('value="U1" selected', false);
        $this->put(route('users.update', $member), array_replace($this->userPayload(), ['division' => 'D2', 'unit' => 'U2']))->assertSessionHasNoErrors();
        $this->assertSame('U2', $member->fresh()->unit);
        $this->put(route('users.update', $member), array_replace($this->userPayload(), ['division' => 'D2', 'unit' => 'U1']))->assertSessionHasErrors('unit');
        $this->assertSame('U2', $member->fresh()->unit);
        $this->get(route('users.index', ['division' => 'D2', 'unit' => 'U2']))->assertOk()->assertSee('organization-member')->assertSee('value="U2" selected', false);
        $this->post(route('users.store'), array_replace($this->userPayload(), ['username' => 'invalid-organization', 'division' => '', 'unit' => 'U1']))->assertSessionHasErrors('unit');
    }

    public function test_report_uses_employee_defaults_and_allows_another_valid_organization(): void
    {
        $admin = $this->setupOrganization();
        $response = $this->get(route('official-reports.create'))->assertOk()->assertSee('<select id="field-division"', false)->assertSee('<select id="field-unit"', false);
        preg_match('/id="report-builder-config"[^>]*>(.*?)<\/script>/s', $response->getContent(), $matches);
        $config = json_decode($matches[1], true);
        $this->assertSame($admin->division, $config['division']);
        $this->assertSame($admin->unit, $config['unit']);
        $this->assertContains(['D2', 'U2'], $config['organizationUnits']);
        $this->postJson(route('official-reports.store'), $this->reportPayload())->assertCreated();
        $report = OfficialReport::firstOrFail();
        $this->assertSame('D2', $report->division);
        $this->assertSame('U2', $report->unit);
        $response = $this->get(route('official-reports.edit', $report))->assertOk();
        preg_match('/id="report-builder-config"[^>]*>(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertSame('U2', json_decode($matches[1], true)['report']['unit']);
        $this->putJson(route('official-reports.update', $report), array_replace($this->reportPayload(), ['unit' => 'U1']))->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->putJson(route('official-reports.update', $report), array_replace($this->reportPayload(), ['unit' => '']))->assertOk();
        $this->assertNull($report->fresh()->unit);
    }
}
