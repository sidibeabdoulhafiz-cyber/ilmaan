<?php

namespace App\Enums;

/** CDC 11.2: how a reward is computed; both are paid as ILMAAN credit. */
enum RewardKind: string
{
    case Credit = 'credit';
    case Commission = 'commission';

    public function label(): string
    {
        return match ($this) {
            self::Credit => 'Crédit fixe',
            self::Commission => 'Commission (% du paiement)',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
