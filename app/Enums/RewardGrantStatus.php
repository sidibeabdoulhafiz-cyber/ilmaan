<?php

namespace App\Enums;

/** CDC 11.2: pending, acquired, used, expired (and cancelled by the team). */
enum RewardGrantStatus: string
{
    case Pending = 'pending';
    case Acquired = 'acquired';
    case Used = 'used';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Acquired => 'Acquise',
            self::Used => 'Utilisée',
            self::Expired => 'Expirée',
            self::Cancelled => 'Annulée',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
