<?php

namespace App\Enums;

/** CDC 11.1 and 11.3: who a reward rule or promo code is for (the referrer, for rules; the client, for codes). */
enum Audience: string
{
    case All = 'all';
    case Clients = 'clients';
    case Partners = 'partners';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Tout le monde',
            self::Clients => 'Clients (hors partenaires)',
            self::Partners => 'Partenaires',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
