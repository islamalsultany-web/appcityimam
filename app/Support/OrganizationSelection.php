<?php

namespace App\Support;

class OrganizationSelection
{
    public static function unitRule(mixed $division): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($division): void {
            if (! is_string($value) || $value === '') return;
            if (! is_string($division) || $division === '') {
                $fail('اختر الشعبة قبل تحديد الوحدة.');
                return;
            }
            foreach (array_keys(ReportAccess::options()['units']) as $key) {
                if (json_decode($key, true) === [$division, $value]) return;
            }
            $fail('الوحدة المختارة لا تتبع الشعبة المحددة.');
        };
    }
}
