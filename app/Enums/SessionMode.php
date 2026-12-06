<?php

namespace App\Enums;

enum SessionMode: string
{
    case Online = 'online';
    case Onsite = 'onsite';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'En ligne',
            self::Onsite => 'Sur place',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->label()])->all();
    }
}
