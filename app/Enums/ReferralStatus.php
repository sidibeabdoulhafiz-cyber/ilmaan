<?php

namespace App\Enums;

/** CDC 11.2: where a referred account stands. */
enum ReferralStatus: string
{
    case Registered = 'registered';
    case Qualified = 'qualified';
    case Rewarded = 'rewarded';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Inscrit',
            self::Qualified => 'A payé',
            self::Rewarded => 'Récompensé',
            self::Rejected => 'Refusé',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
