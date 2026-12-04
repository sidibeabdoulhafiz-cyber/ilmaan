<?php

namespace App\Enums;

enum EntityStatus: string
{
    case Active = 'active';
    case ComingSoon = 'coming_soon';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::ComingSoon => 'Bientôt',
            self::Hidden => 'Masqué',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
