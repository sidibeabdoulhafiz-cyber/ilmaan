<?php

namespace App\Enums;

/** CDC 11.2: who a reward rule pays (double-sided programme). */
enum RewardBeneficiary: string
{
    case Referrer = 'referrer';
    case Referee = 'referee';

    public function label(): string
    {
        return match ($this) {
            self::Referrer => 'Le parrain',
            self::Referee => 'Le filleul',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
