<?php

namespace App\Enums;

/** CDC 9.4: what Sawa rents out. */
enum SpaceKind: string
{
    case Field = 'field';
    case Room = 'room';
    case Venue = 'venue';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Field => 'Terrain',
            self::Room => 'Chambre',
            self::Venue => 'Espace événementiel',
            self::Service => 'Service',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $kind) => [$kind->value => $kind->label()])->all();
    }
}
