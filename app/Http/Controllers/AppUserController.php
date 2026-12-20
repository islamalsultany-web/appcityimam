<?php

namespace App\Http\Controllers;

use App\Exports\AppUsersExport;
use App\Exports\AppUsersTemplateExport;
use App\Http\Requests\ImportAppUsersRequest;
use App\Http\Requests\IndexAppUsersRequest;
use App\Http\Requests\StoreAppUserRequest;
use App\Http\Requests\UpdateAppUserRequest;
use App\Imports\AppUsersImport;
use App\Models\AppUser;
use App\Support\AppAuth;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class AppUserController extends Controller
{
    public function index(IndexAppUsersRequest $request): View
    {
        $filters = $request->validated();
        $query = AppUser::query();

        if (! empty($filters['username'])) {
            $query->where('username', 'like', '%' . $this->escapeLike(trim((string) $filters['username'])) . '%');
        }

        if (! empty($filters['employee_number'])) {
            $query->where('employee_number', 'like', '%' . $this->escapeLike(trim((string) $filters['employee_number'])) . '%');
        }

        if (! empty($filters['badge_number'])) {
            $query->where('badge_number', 'like', '%' . $this->escapeLike(trim((string) $filters['badge_number'])) . '%');
        }

        if (! empty($filters['division'])) {
            $query->where('division', trim((string) $filters['division']));
        }

        if (! empty($filters['unit'])) {
            $query->where('unit', trim((string) $filters['unit']));
        }

        if (! empty($filters['role'])) {
            $query->where('role', (string) $filters['role']);
        }

        $users = $query->latest()->paginate(15)->appends($request->query());

        $userInsights = $this->buildUserInsights();

        return view('users.index', compact('users', 'userInsights'));
    }

    /**
     * أرقام ومخططات صفحة المستخدمين. محمية حتى لا تتعطل الصفحة.
     */
    private function buildUserInsights(): array
    {
        $insights = ['total' => 0, 'new_month' => 0, 'roles' => [], 'divisions' => [], 'with_employee_number' => 0];

        try {
            $insights['total'] = AppUser::query()->count();
            $insights['new_month'] = AppUser::query()->where('created_at', '>=', now()->startOfMonth())->count();
            $insights['with_employee_number'] = AppUser::query()->whereNotNull('employee_number')->where('employee_number', '!=', '')->count();
            $insights['roles'] = AppUser::query()
                ->selectRaw('role, COUNT(*) as aggregate')
                ->groupBy('role')
                ->pluck('aggregate', 'role')
                ->map(fn ($count) => (int) $count)
                ->all();
            $insights['divisions'] = AppUser::query()
                ->whereNotNull('division')
                ->where('division', '!=', '')
                ->selectRaw('division, COUNT(*) as aggregate')
                ->groupBy('division')
                ->orderByDesc('aggregate')
                ->limit(8)
                ->pluck('aggregate', 'division')
                ->map(fn ($count) => (int) $count)
                ->all();
        } catch (\Throwable $e) {
            // تبقى القيم الافتراضية
        }

        return $insights;
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function excelPage(): View
    {
        return view('users.excel');
    }

    public function excelTemplate()
    {
        return Excel::download(new AppUsersTemplateExport(), 'users-template.xlsx');
    }

    public function excelExport()
    {
        return Excel::download(new AppUsersExport(), 'users-export.xlsx');
    }

    public function excelImport(ImportAppUsersRequest $request): RedirectResponse
    {
        set_time_limit(0);

        try {
            $import = new AppUsersImport();

            DB::transaction(function () use ($request, $import): void {
                Excel::import($import, $request->file('excel_file'));
            });

            if ($import->temporaryPasswords !== []) {
                $request->session()->flash('import_temporary_passwords', $import->temporaryPasswords);
            }
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('users.excel')
                ->withErrors([
                    'excel_file' => $this->excelImportErrorMessage($exception),
                ]);
        }

        AuditLogger::security($request, 'users.excel.import');

        $successMessage = 'تم استيراد بيانات المستخدمين بنجاح.';

        if ($import->temporaryPasswords !== []) {
            $successMessage .= ' تم ضبط كلمة المرور للمستخدمين الجدد على النمط Aa ثم الرقم الوظيفي مكرراً، وظهرت في الجدول أدناه.';
        }

        return redirect()->route('users.excel')->with('success', $successMessage);
    }

    public function store(StoreAppUserRequest $request): RedirectResponse
    {
        $data = $this->normalizeUserPayload($request->validated());
        $data['password'] = Hash::make($data['password']);

        $user = AppUser::create($data);
        $this->syncUserRole($user, (string) ($data['role'] ?? 'asker'));
        AuditLogger::security($request, 'users.store', [
            'username' => $data['username'] ?? null,
            'role' => $data['role'] ?? null,
        ]);

        return redirect()->route('users.index')->with('success', 'تم إنشاء المستخدم بنجاح.');
    }

    public function show(AppUser $user): View
    {
        return view('users.show', compact('user'));
    }

    public function edit(AppUser $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UpdateAppUserRequest $request, AppUser $user): RedirectResponse
    {
        $data = $this->normalizeUserPayload($request->validated());
        $data['password'] = Hash::make($data['password']);

        if ($this->isAdminUser($user) && ($data['role'] ?? '') !== 'admin' && $this->adminUsersCount() <= 1) {
            return redirect()
                ->route('users.edit', $user)
                ->withErrors(['role' => 'لا يمكن تغيير دور آخر مدير نظام في المنصة.']);
        }

        $user->update($data);
        $this->syncUserRole($user, (string) ($data['role'] ?? $user->role));
        AuditLogger::security($request, 'users.update', [
            'target_user_id' => $user->id,
            'username' => $user->username,
        ], targetType: AppUser::class, targetId: $user->id);

        return redirect()->route('users.index')->with('success', 'تم تحديث المستخدم بنجاح.');
    }

    public function destroy(Request $request, AppUser $user): RedirectResponse
    {
        $authUserId = AppAuth::id($request) ?? 0;

        if ($user->id === $authUserId) {
            return redirect()
                ->route('users.index')
                ->withErrors(['delete' => 'لا يمكنك حذف حسابك الحالي.']);
        }

        if ($this->isAdminUser($user) && $this->adminUsersCount() <= 1) {
            return redirect()
                ->route('users.index')
                ->withErrors(['delete' => 'لا يمكن حذف آخر مدير نظام في المنصة.']);
        }

        $user->delete();
        AuditLogger::security($request, 'users.delete', [
            'target_user_id' => $user->id,
            'username' => $user->username,
        ], targetType: AppUser::class, targetId: $user->id);

        return redirect()->route('users.index')->with('success', 'تم حذف المستخدم بنجاح.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $authUserId = AppAuth::id($request) ?? 0;
        $protectedIds = collect([$authUserId]);

        $primaryAdmin = AppUser::query()
            ->where(function ($query): void {
                $query->where('role', 'admin')
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'admin'));
            })
            ->orderBy('id')
            ->first();

        if ($primaryAdmin) {
            $protectedIds->push($primaryAdmin->id);
        }

        $deletedCount = AppUser::query()
            ->whereNotIn('id', $protectedIds->unique()->values()->all())
            ->delete();
        AuditLogger::security($request, 'users.bulk_delete', [
            'deleted_count' => $deletedCount,
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "تم حذف {$deletedCount} مستخدم. تم الإبقاء على حسابك ومدير النظام الأساسي.");
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    private function excelImportErrorMessage(\Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'Duplicate') || str_contains($message, '1062')) {
            return 'فشل الاستيراد: يوجد اسم مستخدم مكرر في الملف أو في قاعدة البيانات. تأكد أن كل اسم مستخدم فريد.';
        }

        if (str_contains($message, 'RoleDoesNotExist') || str_contains($message, 'roles')) {
            return 'فشل الاستيراد: أدوار النظام غير مهيأة على السيرفر. نفّذ: php artisan db:seed --class=PermissionSystemSeeder';
        }

        if (str_contains($message, 'responder_scopes') || str_contains($message, 'Unknown column')) {
            return 'فشل الاستيراد: قاعدة البيانات على السيرفر تحتاج تحديث. نفّذ: php artisan migrate --force';
        }

        return 'فشل استيراد الملف. تحقق من ترتيب أعمدة النموذج (اسم المستخدم، كلمة المرور، تأكيد كلمة المرور، الرقم الوظيفي...) أو راجع سجل Laravel على السيرفر.';
    }

    private function normalizeUserPayload(array $data): array
    {
        unset($data['password_confirmation']);

        $data['responder_scopes'] = AppUser::sanitizeResponderScopes(
            $data['responder_scopes'] ?? [],
            (string) ($data['role'] ?? 'asker')
        );

        return $data;
    }

    private function syncUserRole(AppUser $user, string $role): void
    {
        if (! in_array($role, AppUser::ROLE_OPTIONS, true)) {
            $role = 'asker';
        }

        \Spatie\Permission\Models\Role::findOrCreate($role, 'web');
        $user->syncRoles([$role]);
    }

    private function isAdminUser(AppUser $user): bool
    {
        return $user->role === 'admin' || $user->hasRole('admin');
    }

    private function adminUsersCount(): int
    {
        return AppUser::query()
            ->where(function ($query): void {
                $query->where('role', 'admin')
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'admin'));
            })
            ->count();
    }
}
