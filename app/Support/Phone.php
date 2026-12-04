<?php

namespace App\Support;

/** Ivorian phone numbers: stored as +225 followed by 10 digits (CDC 4). */
final class Phone
{
    public const PATTERN = '/^\+225\d{10}$/';

    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '00225')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '225') && strlen($digits) === 13) {
            $digits = substr($digits, 3);
        }

        return '+225'.$digits;
    }

    public static function looksLikePhone(string $value): bool
    {
        return (bool) preg_match('/^[+\d][\d\s.-]{7,}$/', trim($value));
    }
}
