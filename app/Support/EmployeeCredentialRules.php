<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeCredentialRules
{
    /**
     * @return list<\Illuminate\Contracts\Validation\ValidationRule|string>
     */
    public static function usernameRules(?string $employeeNumber, ?int $ignoreUserId = null): array
    {
        $employeeNumber = trim((string) $employeeNumber);

        $rules = [
            'required',
            'string',
            'max:60',
        ];

        if ($ignoreUserId !== null) {
            $rules[] = Rule::unique('app_users', 'username')->ignore($ignoreUserId);
        } else {
            $rules[] = Rule::unique('app_users', 'username');
        }

        if ($employeeNumber !== '') {
            $rules[] = Rule::notIn([$employeeNumber]);
            $rules[] = function (string $attribute, mixed $value, \Closure $fail) use ($employeeNumber): void {
                if (trim((string) $value) === $employeeNumber) {
                    $fail('لا يمكن استخدام الرقم الوظيفي كاسم مستخدم.');
                }
            };
        }

        $rules[] = function (string $attribute, mixed $value, \Closure $fail) use ($ignoreUserId): void {
            if (strcasecmp(trim((string) $value), 'admin') !== 0) {
                return;
            }

            $owner = $ignoreUserId ? \App\Models\AppUser::query()->find($ignoreUserId) : null;
            if (! $owner || strcasecmp((string) $owner->username, 'admin') !== 0) {
                $fail('اسم المستخدم admin محجوز لحساب مدير النظام.');
            }
        };

        return $rules;
    }

    /**
     * @return list<\Illuminate\Contracts\Validation\ValidationRule|string>
     */
    public static function passwordRules(?string $employeeNumber, bool $required = true): array
    {
        $employeeNumber = trim((string) $employeeNumber);

        $rules = [
            $required ? 'required' : 'nullable',
            'string',
            'confirmed',
            Password::defaults(),
        ];

        if ($employeeNumber !== '') {
            $rules[] = function (string $attribute, mixed $value, \Closure $fail) use ($employeeNumber): void {
                if ((string) $value === $employeeNumber) {
                    $fail('لا يمكن استخدام الرقم الوظيفي ككلمة مرور.');
                }
            };
        }

        return $rules;
    }

    public static function validationMessages(): array
    {
        return [
            'username.required' => 'اسم المستخدم مطلوب.',
            'username.not_in' => 'لا يمكن استخدام الرقم الوظيفي كاسم مستخدم.',
            'username.unique' => 'اسم المستخدم مستخدم مسبقاً، اختر اسماً آخر.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.confirmed' => 'تأكيد كلمة المرور لا يطابق كلمة المرور.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن :min حرفاً.',
            'password.letters' => 'يجب أن تحتوي كلمة المرور على حرف واحد على الأقل.',
            'password.numbers' => 'يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.',
            'password.mixed' => 'يجب أن تحتوي كلمة المرور على أحرف كبيرة وصغيرة معاً.',
            'password.symbols' => 'يجب أن تحتوي كلمة المرور على رمز واحد على الأقل.',
            'password.uncompromised' => 'كلمة المرور هذه ظهرت في تسريبات معروفة. اختر كلمة مرور أخرى.',
            'password_confirmation.required' => 'تأكيد كلمة المرور مطلوب.',
        ];
    }
}
