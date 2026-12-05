<?php

namespace App\Enums;

/** CDC 6.5: what a logo in the band stands for. */
enum LogoType: string
{
    case Client = 'client';
    case Partner = 'partner';
    case Institutional = 'institutional';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Client',
            self::Partner => 'Partenaire',
            self::Institutional => 'Partenaire institutionnel',
        };
    }

    /** Title of its own band when the admin splits the band by type. */
    public function defaultTitle(): string
    {
        return match ($this) {
            self::Client => 'Ils nous font confiance',
            self::Partner => 'Nos partenaires',
            self::Institutional => 'Nos partenaires institutionnels',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
