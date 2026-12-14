<?php

namespace App\Http\Controllers;

use App\Support\AppAuth;
use App\Support\AuditLogger;
use App\Support\PortalFollowupQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class HrFollowupController extends Controller
{
    public function index(Request $request): View
    {
        $user = AppAuth::user($request);
        $resolved = PortalFollowupQuery::resolve($request, $user);
        $canSearch = $resolved['can_search'];
        $queryText = $resolved['query'];
        $startDate = $this->dateQuery($request, 'start_date');
        $endDate = $this->dateQuery($request, 'end_date');

        $report = null;
        $error = $resolved['error'];
        $baseUrl = (string) config('portal.hr_api_url');
        $token = (string) config('portal.hr_api_token');

        if ($error === null && $queryText === '') {
            $error = $canSearch
                ? 'أدخل الرقم الوظيفي أو رقم الباج أو الاسم لعرض بيانات المتابعة.'
                : 'لا يوجد رقم وظيفي مرتبط بهذا الحساب، لذلك لا يمكن جلب بيانات الخدمات الإدارية.';
        } elseif ($error === null && $startDate !== null && $endDate !== null && $startDate > $endDate) {
            $error = 'تاريخ النهاية يجب أن يكون أكبر من أو يساوي تاريخ البداية.';
        } elseif ($error === null && ! PortalFollowupQuery::apiConfigured($baseUrl, $token)) {
            $error = 'خدمة المتابعة غير مُعدّة على الخادم.';
        } elseif ($error === null) {
            try {
                $response = Http::withToken($token)
                    ->timeout(20)
                    ->acceptJson()
                    ->get(rtrim($baseUrl, '/').'/api/portal/employee-followup', array_filter([
                        'q' => $queryText,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ]));

                if ($response->status() === 404) {
                    $error = (string) ($response->json('message') ?: 'لم يتم العثور على منتسب مطابق.');
                } elseif ($response->failed()) {
                    $error = 'تعذر جلب البيانات من نظام الموارد البشرية.';
                } else {
                    $report = $response->json();
                }
            } catch (Throwable) {
                $error = 'تعذر الاتصال بنظام الموارد البشرية.';
            }
        }

        AuditLogger::security($request, 'portal.followup.view', [
            'system' => 'hr',
            'query' => $queryText,
            'outcome' => $error ? 'failed' : 'ok',
        ]);

        return view('hr.followup', [
            'canSearch' => $canSearch,
            'queryText' => $queryText,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'report' => is_array($report) ? $report : null,
            'error' => $error,
            'section' => $this->sectionQuery($request),
            'filters' => array_filter([
                'q' => $canSearch && $queryText !== '' ? $queryText : null,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]),
        ]);
    }

    private function sectionQuery(Request $request): ?string
    {
        $section = $request->query('section');
        $allowed = ['leaves', 'balance', 'hourly_leaves', 'appreciation_letters', 'annual_increments', 'penalties', 'land_plots'];

        return is_string($section) && in_array($section, $allowed, true) ? $section : null;
    }

    private function dateQuery(Request $request, string $key): ?string
    {
        $value = trim((string) $request->query($key, ''));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
