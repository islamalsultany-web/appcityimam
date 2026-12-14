<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HrFollowupTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('hr.followup'))->assertRedirect(route('login.form'));
    }

    public function test_portal_button_opens_followup_fed_by_the_hr_api(): void
    {
        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);

        Http::fake([
            '*/api/portal/employee-followup*' => Http::response([
                'employee' => [
                    'full_name' => 'أحمد علي',
                    'employee_number' => '33823',
                    'badge_number' => '900',
                    'division_name' => 'الإدارة',
                    'unit_name' => 'الذاتية',
                    'job_title' => 'موظف',
                ],
                'counts' => ['leave_records' => 2, 'remaining_leave_balance' => 11, 'hourly_leaves' => 0, 'appreciation_letters' => 1, 'annual_increments' => 0, 'penalties' => 0, 'land_plots' => 0],
                'leaves' => [['from_date' => '2026-01-01', 'to_date' => '2026-01-03', 'status' => 'إجازة اعتيادية', 'days' => 3, 'note' => null]],
                'hourly_leaves' => [],
                'appreciation_letters' => [],
                'annual_increments' => [],
                'penalties' => [],
                'land_plots' => [],
            ]),
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee(route('hr.followup'), false);

        $this->actingAs($user)->get(route('hr.followup'))
            ->assertOk()
            ->assertSee('أحمد علي')
            ->assertSee('إجازة اعتيادية')
            ->assertSee('01/01/2026')
            ->assertSee('03/01/2026');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/portal/employee-followup')
                && $request['q'] === '33823'
                && $request->hasHeader('Authorization');
        });
    }

    public function test_clicking_a_followup_card_shows_only_that_section(): void
    {
        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);

        Http::fake([
            '*/api/portal/employee-followup*' => Http::response([
                'employee' => ['full_name' => 'أحمد علي', 'employee_number' => '33823'],
                'counts' => ['leave_records' => 1, 'remaining_leave_balance' => 4, 'hourly_leaves' => 0, 'appreciation_letters' => 0, 'annual_increments' => 0, 'penalties' => 1, 'land_plots' => 0],
                'leaves' => [['from_date' => '2026-01-01', 'to_date' => '2026-01-03', 'status' => 'إجازة اعتيادية', 'days' => 3, 'note' => null]],
                'hourly_leaves' => [],
                'appreciation_letters' => [],
                'annual_increments' => [],
                'penalties' => [['book_number' => '77', 'book_date' => '2026-02-01', 'penalty_type' => 'إنذار', 'subject' => 'تأخير']],
                'land_plots' => [],
                'sections' => [
                    ['key' => 'salaries', 'label' => 'الرواتب', 'count' => 1, 'columns' => ['المبلغ'], 'rows' => [['500']]],
                    ['key' => 'advances', 'label' => 'السلف', 'count' => 1, 'columns' => ['المبلغ'], 'rows' => [['900']]],
                ],
            ]),
        ]);

        $this->actingAs($user)->get(route('hr.followup', ['section' => 'penalties']))
            ->assertOk()
            ->assertSee('إنذار')
            ->assertDontSee('إجازة اعتيادية');

        $this->actingAs($user)->get(route('hr.followup', ['section' => 'leaves']))
            ->assertOk()
            ->assertSee('إجازة اعتيادية')
            ->assertDontSee('إنذار');

        config(['portal.finance_api_url' => 'http://finance.test']);
        $this->actingAs($user)->get(route('finance.followup', ['section' => 'advances']))
            ->assertOk()
            ->assertSee('900')
            ->assertDontSee('500');
    }

    public function test_finance_and_assets_cards_load_followup_from_their_apis(): void
    {
        config([
            'portal.finance_api_url' => 'http://finance.test',
            'portal.assets_api_url' => 'http://assets.test',
        ]);
        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);
        Http::fake([
            'http://finance.test/*' => Http::response([
                'employee' => ['full_name' => 'سامي محمد', 'employee_number' => '33823'],
                'sections' => [
                    ['key' => 'salaries', 'label' => 'رواتب المنتسبين', 'count' => 1, 'columns' => ['الشهر', 'صافي الاستحقاق'], 'rows' => [['كانون', '500000']]],
                ],
            ]),
            'http://assets.test/*' => Http::response([
                'employee' => ['full_name' => 'سامي محمد', 'employee_number' => '33823'],
                'sections' => [
                    ['key' => 'assets', 'label' => 'المواد على الذمة', 'count' => 1, 'columns' => ['اسم المادة'], 'rows' => [['حاسبة']]],
                ],
            ]),
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee(route('finance.followup'), false)
            ->assertSee(route('assets.followup'), false);

        $this->actingAs($user)->get(route('finance.followup'))
            ->assertOk()
            ->assertSee('رواتب المنتسبين')
            ->assertSee('500000');

        $this->actingAs($user)->get(route('assets.followup'))
            ->assertOk()
            ->assertSee('المواد على الذمة')
            ->assertSee('حاسبة');
    }

    public function test_non_admin_cannot_search_another_employee_number(): void
    {
        Http::fake([
            '*/api/portal/employee-followup*' => Http::response([
                'employee' => ['full_name' => 'مالك الحساب', 'employee_number' => '33823'],
                'counts' => ['leave_records' => 0, 'remaining_leave_balance' => 0, 'hourly_leaves' => 0, 'appreciation_letters' => 0, 'annual_increments' => 0, 'penalties' => 0, 'land_plots' => 0],
                'leaves' => [],
                'hourly_leaves' => [],
                'appreciation_letters' => [],
                'annual_increments' => [],
                'penalties' => [],
                'land_plots' => [],
            ]),
        ]);

        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);

        $this->actingAs($user)->get(route('hr.followup', ['q' => '99999']))
            ->assertOk()
            ->assertSee('مالك الحساب');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/portal/employee-followup')
                && $request['q'] === '33823';
        });
        Http::assertNotSent(function ($request) {
            return ($request['q'] ?? null) === '99999';
        });
    }

    public function test_followup_fails_closed_without_api_token(): void
    {
        config(['portal.hr_api_token' => '']);
        Http::fake();

        $user = AppUser::factory()->create([
            'role' => 'asker',
            'employee_number' => '33823',
            'must_change_credentials' => false,
        ]);

        $this->actingAs($user)->get(route('hr.followup'))
            ->assertOk()
            ->assertSee('خدمة المتابعة غير مُعدّة على الخادم.');

        Http::assertNothingSent();
    }
}
