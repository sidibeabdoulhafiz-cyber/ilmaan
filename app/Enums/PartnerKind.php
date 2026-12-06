<?php

namespace App\Enums;

/** CDC 11.3: the kinds of partners. */
enum PartnerKind: string
{
    case Agency = 'agency';
    case Influencer = 'influencer';
    case School = 'school';
    case Company = 'company';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Agency => 'Agence',
            self::Influencer => 'Influenceur',
            self::School => 'École ou centre de formation',
            self::Company => 'Entreprise',
            self::Other => 'Autre',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
