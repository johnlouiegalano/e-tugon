<?php

namespace App\Support;

class PhilippineMobileNumber
{
    public const REGEX = '/^(09\d{9}|\+639\d{9})$/';

    public const ERROR_MESSAGE = 'Contact number must be an 11-digit Philippine mobile number starting with 09 (or +639).';

    public static function sanitize(mixed $value, bool $emptyAsNull = false): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $stripped = preg_replace('/[\s\-]+/', '', $value);
        $stripped = is_string($stripped) ? $stripped : $value;

        if ($emptyAsNull && $stripped === '') {
            return null;
        }

        return $stripped;
    }

    /** @return array<int, string> */
    public static function rules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'regex:'.self::REGEX,
        ];
    }

    public static function normalize(string $value): string
    {
        $sanitized = self::sanitize($value);
        $cleaned = is_string($sanitized) ? $sanitized : $value;

        return preg_replace('/^\+63/', '0', $cleaned) ?? $cleaned;
    }
}
