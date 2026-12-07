<?php

namespace App\Enums;

/** How a space is booked and priced: the booking form and the quote line follow it. */
enum PriceUnit: string
{
    case Hour = 'hour';
    case Day = 'day';
    case Night = 'night';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Hour => 'À l’heure',
            self::Day => 'À la journée',
            self::Night => 'À la nuit',
            self::Event => 'Par événement',
        };
    }

    /** Shown after a price: "25 000 FCFA l’heure". */
    public function per(): string
    {
        return match ($this) {
            self::Hour => 'l’heure',
            self::Day => 'la journée',
            self::Night => 'la nuit',
            self::Event => 'l’événement',
        };
    }

    /** Hours are chosen within one day; days and nights span dates. */
    public function usesTimes(): bool
    {
        return $this === self::Hour || $this === self::Event;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $unit) => [$unit->value => $unit->label()])->all();
    }
}
