<?php

namespace App\Enums;

/** CDC 12: the Mobile Money services used in Côte d'Ivoire. */
enum MobileMoneyOperator: string
{
    case Wave = 'wave';
    case Orange = 'orange';
    case Mtn = 'mtn';
    case Moov = 'moov';

    public function label(): string
    {
        return match ($this) {
            self::Wave => 'Wave',
            self::Orange => 'Orange Money',
            self::Mtn => 'MTN MoMo',
            self::Moov => 'Moov Money',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
