<?php

namespace App\Imports;

use App\Models\AppUser;
use App\Support\EmployeeCredentialSecurity;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;
use Spatie\Permission\Models\Role;

class AppUsersImport implements OnEachRow
{
    /** @var array<string,string> */
    private array $hashCache = [];

    /** @var array<string, int> */
    private array $columns = [];

    private bool $hasHeaders = false;

    /** @var list<array{employee_number: ?string, username: string, temporary_password: string}> */
    public array $temporaryPasswords = [];

    /** @var array<string, AppUser> */
    private array $byEmployee = [];

    /** @var array<string, AppUser> */
    private array $byUsername = [];

    private bool $indexed = false;

    public function onRow(Row $row): void
    {
        if ($row->getIndex() === 1) {
            $this->captureHeaders($row->toArray());

            return;
        }

        $this->ensureIndex();

        $source = $row->toArray();

        if ($this->isRowEmpty($source)) {
            return;
        }

        $employeeNumber = $this->cell($source, 'employee_number', 3);

        $username = $this->cell($source, 'username', 0);
        if ($username === null && $employeeNumber !== null) {
            $username = $employeeNumber;
        }
        if ($username === null) {
            $username = 'user_' . now()->format('YmdHis') . '_' . Str::lower(Str::random(4));
        }

        $passwordFromFile = $this->cell($source, 'password', 1);

        $role = Str::lower((string) ($this->cell($source, 'role', 7) ?? 'asker'));
        if (! in_array($role, AppUser::IMPORTABLE_ROLES, true)) {
            $role = 'asker';
        }

        $payload = [
            'employee_number' => $employeeNumber,
            'badge_number' => $this->cell($source, 'badge_number', 4),
            'division' => $this->cell($source, 'division', 5),
            'unit' => $this->cell($source, 'unit', 6),
            'role' => $role,
            'responder_scopes' => in_array($role, ['responder', 'admin'], true) ? ['all'] : [],
        ];

        $user = $this->findExistingUser($employeeNumber, $username);
        $keepAdmin = \App\Support\AdminRoleGuard::shouldKeepAdminPrivileges($user);
        $resolvedUsername = $user
            ? ($this->shouldRefreshUsernameFromImport($user, $username, $employeeNumber)
                ? $this->resolveAvailableUsername($username, $employeeNumber, $user->id)
                : $user->username)
            : $this->resolveAvailableUsername($username, $employeeNumber);

        $this->applyImportedPassword(
            payload: $payload,
            passwordFromFile: $passwordFromFile,
            employeeNumber: $employeeNumber,
            resolvedUsername: $resolvedUsername,
            isNewUser: ! $user,
        );

        if ($keepAdmin) {
            unset($payload['role'], $payload['responder_scopes']);
        }

        if ($user) {
            if (! $keepAdmin && $this->shouldRefreshUsernameFromImport($user, $username, $employeeNumber)) {
                $user->username = $resolvedUsername;
            }

            $previousUsername = (string) $user->username;
            $user->fill($payload);
            $user->save();
            if ($previousUsername !== $user->username) {
                unset($this->byUsername[$previousUsername]);
            }
        } else {
            $user = AppUser::query()->create(array_merge([
                'username' => $resolvedUsername,
            ], $payload));
        }

        $this->remember($user);

        if ($keepAdmin) {
            \App\Support\AdminRoleGuard::ensureFullAccess($user);
        } elseif (in_array($role, AppUser::IMPORTABLE_ROLES, true)) {
            $user->syncRoles([$role]);
        }
    }

    private function ensureIndex(): void
    {
        if ($this->indexed) {
            return;
        }

        foreach (AppUser::IMPORTABLE_ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }

        foreach (AppUser::query()->get() as $user) {
            $this->remember($user);
        }

        $this->indexed = true;
    }

    private function remember(AppUser $user): void
    {
        $employeeNumber = trim((string) $user->employee_number);
        if ($employeeNumber !== '') {
            $this->byEmployee[$employeeNumber] = $user;
        }

        $username = trim((string) $user->username);
        if ($username !== '') {
            $this->byUsername[$username] = $user;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyImportedPassword(
        array &$payload,
        ?string $passwordFromFile,
        ?string $employeeNumber,
        string $resolvedUsername,
        bool $isNewUser,
    ): void {
        $standardPassword = EmployeeCredentialSecurity::standardPassword($employeeNumber);

        if ($passwordFromFile !== null && $passwordFromFile !== '') {
            $acceptable = ($standardPassword !== null && $passwordFromFile === $standardPassword)
                || EmployeeCredentialSecurity::isImportPasswordAcceptable($passwordFromFile, $employeeNumber);

            if (! $acceptable) {
                $this->assignGeneratedPassword($payload, $employeeNumber, $resolvedUsername, $isNewUser);

                return;
            }

            $payload['password'] = $this->hashPassword($passwordFromFile);
            $payload['must_change_credentials'] = EmployeeCredentialSecurity::importRequiresCredentialChange(
                $resolvedUsername,
                $passwordFromFile,
                $employeeNumber
            );

            return;
        }

        if (! $isNewUser) {
            return;
        }

        $this->assignGeneratedPassword($payload, $employeeNumber, $resolvedUsername, true);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assignGeneratedPassword(
        array &$payload,
        ?string $employeeNumber,
        string $resolvedUsername,
        bool $recordTemporaryPassword,
    ): void {
        $plainPassword = EmployeeCredentialSecurity::standardPassword($employeeNumber) ?? Str::password(16);

        $payload['password'] = $this->hashPassword($plainPassword);
        $payload['must_change_credentials'] = EmployeeCredentialSecurity::standardPassword($employeeNumber) === null
            || EmployeeCredentialSecurity::importRequiresCredentialChange($resolvedUsername, $plainPassword, $employeeNumber);

        if ($recordTemporaryPassword) {
            $this->temporaryPasswords[] = [
                'employee_number' => $employeeNumber,
                'username' => $resolvedUsername,
                'temporary_password' => $plainPassword,
            ];
        }
    }

    private function hashPassword(string $plainPassword): string
    {
        if (! isset($this->hashCache[$plainPassword])) {
            // Lower cost so a full staff file finishes before the gateway times out.
            // Hash::check still accepts this hash at login.
            $this->hashCache[$plainPassword] = Hash::make($plainPassword, ['rounds' => 8]);
        }

        return $this->hashCache[$plainPassword];
    }

    private function findExistingUser(?string $employeeNumber, string $username): ?AppUser
    {
        if ($employeeNumber !== null && isset($this->byEmployee[$employeeNumber])) {
            return $this->byEmployee[$employeeNumber];
        }

        return $this->byUsername[$username] ?? null;
    }

    private function shouldRefreshUsernameFromImport(AppUser $user, string $importedUsername, ?string $employeeNumber): bool
    {
        $importedUsername = trim($importedUsername);
        $currentUsername = trim((string) $user->username);

        if ($importedUsername === '' || $importedUsername === $currentUsername) {
            return false;
        }

        if ($employeeNumber !== null && $importedUsername === $employeeNumber) {
            return false;
        }

        $storedEmployeeNumber = trim((string) $user->employee_number);

        if ($storedEmployeeNumber !== '' && $currentUsername === $storedEmployeeNumber) {
            return true;
        }

        return $storedEmployeeNumber === '';
    }

    private function resolveAvailableUsername(string $username, ?string $employeeNumber, ?int $ignoreUserId = null): string
    {
        $username = Str::limit(trim($username), 255, '');

        if ($username === '') {
            $username = $employeeNumber ?? ('user_' . Str::lower(Str::random(8)));
        }

        if (! $this->usernameIsTaken($username, $ignoreUserId)) {
            return $username;
        }

        if ($employeeNumber !== null && $employeeNumber !== '') {
            $withEmployeeNumber = Str::limit($username . ' - ' . $employeeNumber, 255, '');

            if (! $this->usernameIsTaken($withEmployeeNumber, $ignoreUserId)) {
                return $withEmployeeNumber;
            }
        }

        do {
            $candidate = Str::limit($username . ' - ' . Str::lower(Str::random(4)), 255, '');
        } while ($this->usernameIsTaken($candidate, $ignoreUserId));

        return $candidate;
    }

    private function usernameIsTaken(string $username, ?int $ignoreUserId = null): bool
    {
        $existing = $this->byUsername[$username] ?? null;

        if (! $existing) {
            return false;
        }

        return $ignoreUserId === null || (int) $existing->id !== $ignoreUserId;
    }

    /**
     * @param  array<int, mixed>  $source
     */
    private function captureHeaders(array $source): void
    {
        foreach ($source as $index => $label) {
            $key = $this->headerKey($label);

            if ($key !== null) {
                $this->columns[$key] = (int) $index;
            }
        }

        $this->hasHeaders = isset($this->columns['username']) || isset($this->columns['employee_number']);
    }

    private function headerKey(mixed $label): ?string
    {
        $text = mb_strtolower(str_replace([' ', '_', 'ـ'], '', trim((string) $label)));

        return match ($text) {
            'username', 'اسمالمستخدم' => 'username',
            'password', 'كلمةالمرور' => 'password',
            'employeenumber', 'الرقمالوظيفي' => 'employee_number',
            'badgenumber', 'رقمالباج' => 'badge_number',
            'division', 'الشعبة' => 'division',
            'unit', 'الوحدة' => 'unit',
            'role', 'الدور' => 'role',
            default => null,
        };
    }

    /**
     * @param  array<int, mixed>  $source
     */
    private function cell(array $source, string $key, int $fallback): ?string
    {
        if ($this->hasHeaders) {
            if (! isset($this->columns[$key])) {
                return null;
            }

            return $this->clean($source[$this->columns[$key]] ?? null);
        }

        return $this->clean($source[$fallback] ?? null);
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->clean($value) !== null) {
                return false;
            }
        }

        return true;
    }
}
