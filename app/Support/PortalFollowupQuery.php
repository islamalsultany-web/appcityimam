<?php

namespace App\Support;

use App\Models\AppUser;
use Illuminate\Http\Request;

class PortalFollowupQuery
{
    public const MAX_QUERY_LENGTH = 120;

    /**
     * Resolve the follow-up search query with admin-only free search.
     * Non-admins are always limited to their own employee number (IDOR guard).
     *
     * @return array{can_search: bool, query: string, error: ?string}
     */
    public static function resolve(Request $request, ?AppUser $user): array
    {
        $canSearch = $user !== null && AdminRoleGuard::isAdmin($user);
        $ownNumber = trim((string) ($user->employee_number ?? ''));
        $queryText = $canSearch ? trim((string) $request->query('q', $ownNumber)) : $ownNumber;

        if ($queryText !== '' && mb_strlen($queryText) > self::MAX_QUERY_LENGTH) {
            return [
                'can_search' => $canSearch,
                'query' => '',
                'error' => 'نص البحث طويل جداً. استخدم الرقم الوظيفي أو رقم الباج أو اسماً أقصر.',
            ];
        }

        if ($queryText !== '' && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $queryText) === 1) {
            return [
                'can_search' => $canSearch,
                'query' => '',
                'error' => 'نص البحث يحتوي رموزاً غير مسموحة.',
            ];
        }

        return [
            'can_search' => $canSearch,
            'query' => $queryText,
            'error' => null,
        ];
    }

    public static function apiConfigured(?string $baseUrl, ?string $token): bool
    {
        return is_string($baseUrl) && trim($baseUrl) !== ''
            && is_string($token) && trim($token) !== '';
    }
}
