<?php

namespace App\Support;

/**
 * Whitelist for design-token values coming from the admin, to prevent CSS injection.
 */
final class ThemeValue
{
    public static function isSafe(string $value): bool
    {
        $value = trim($value);

        return (bool) (
            preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)                       // colour
            || preg_match('/^\d{1,3}(\.\d+)?(px|rem|em|%)$/', $value)         // size / radius
            || preg_match('/^[a-zA-Z0-9 ,\'"-]{1,200}$/', $value)             // font stack, keywords
        ) && ! str_contains($value, ';') && ! str_contains($value, '}');
    }
}
