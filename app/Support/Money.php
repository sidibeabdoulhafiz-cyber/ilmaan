<?php

namespace App\Support;

/** CDC 4: amounts displayed as "1 500 FCFA". */
final class Money
{
    public static function fcfa(int|float|null $amount): string
    {
        return $amount === null ? '' : number_format((float) $amount, 0, ',', "\u{202F}").' FCFA';
    }

    /** "2500.50" -> 250050, without floating point. */
    public static function decimalToMinor(string $decimal): int
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', trim($decimal), $m) !== 1) {
            return 0;
        }

        $minor = ((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '0', 2, '0');

        return $m[1] === '-' ? -$minor : $minor;
    }
}
