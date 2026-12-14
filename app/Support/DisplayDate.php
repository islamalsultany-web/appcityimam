<?php

namespace App\Support;

class DisplayDate
{
    public static function value(mixed $value): mixed
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return $value;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return $value;
        }

        return "$parts[3]/$parts[2]/$parts[1]";
    }
}
