<?php

namespace App\Support;

/** CDC 4: amounts displayed as "1 500 FCFA". */
final class Money
{
    public static function fcfa(int|float|null $amount): string
    {
        return $amount === null ? '' : number_format((float) $amount, 0, ',', "\u{202F}").' FCFA';
    }
}
