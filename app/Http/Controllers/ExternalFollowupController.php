<?php

namespace App\Http\Controllers;

use App\Support\AppAuth;
use App\Support\AuditLogger;
use App\Support\PortalFollowupQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class ExternalFollowupController extends Controller
{
    public function finance(Request $request): View
    {
        return $this->show(
            $request,
            'finance',
            'الخدمات المالية',
            'بيانات المتابعة تُجلب من نظام الإدارة المالية.',
            (string) config('portal.finance_api_url'),
            (string) config('portal.finance_api_token'),
            'لا يمكن جلب بيانات الخدمات المالية.'
        );
    }

    public function assets(Request $request): View
    {
        return $this->show(
            $request,
            'assets',
            'إدارة الموجودات الثابتة',
            'بيانات المتابعة تُجلب من نظام الموجودات الثابتة.',
            (string) config('portal.assets_api_url'),
            (string) config('portal.assets_api_token'),
            'لا يمكن جلب بيانات الموجودات الثابتة.'
        );
    }

    private function show(Request $request, string $system, string $title, string $subtitle, string $baseUrl, string $token, string $missingNumber): View
    {
        $user = AppAuth::user($request);
        $resolved = PortalFollowupQuery::resolve($request, $user);
        $canSearch = $resolved['can_search'];
        $queryText = $resolved['query'];
        $startDate = $this->dateQuery($request, 'start_date');
        $endDate = $this->dateQuery($request, 'end_date');
        $report = null;
        $error = $resolved['error'];

        if ($error === null && $queryText === '') {
            $error = $canSearch
                ? 'أدخل الرقم الوظيفي أو رقم الباج أو الاسم لعرض بيانات المتابعة.'
                : 'لا يوجد رقم وظيفي مرتبط بهذا الحساب، لذلك '.$missingNumber;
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
                    $error = 'تعذر جلب البيانات.';
                } else {
                    $report = $response->json();
                }
            } catch (Throwable) {
                $error = 'تعذر الاتصال بالنظام.';
            }
        }

        AuditLogger::security($request, 'portal.followup.view', [
            'system' => $system,
            'query' => $queryText,
            'outcome' => $error ? 'failed' : 'ok',
        ]);

        return view('external.followup', [
            'system' => $system,
            'title' => $title,
            'subtitle' => $subtitle,
            'canSearch' => $canSearch,
            'queryText' => $queryText,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'report' => is_array($report) ? $report : null,
            'error' => $error,
            'section' => $this->sectionQuery($request, is_array($report) ? $report : null),
            'filters' => array_filter([
                'q' => $canSearch && $queryText !== '' ? $queryText : null,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $report
     */
    private function sectionQuery(Request $request, ?array $report): ?string
    {
        $section = $request->query('section');
        $allowed = array_values(array_filter(array_map(
            static fn ($item) => is_array($item) ? ($item['key'] ?? null) : null,
            $report['sections'] ?? []
        )));

        return is_string($section) && in_array($section, $allowed, true) ? $section : null;
    }

    private function dateQuery(Request $request, string $key): ?string
    {
        $value = trim((string) $request->query($key, ''));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
