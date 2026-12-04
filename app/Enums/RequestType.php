<?php

namespace App\Enums;

/** CDC 8.1: routing by request type. */
enum RequestType: string
{
    case CreativeQuote = 'creative_quote';
    case Training = 'training';
    case Booking = 'booking';
    case Partnership = 'partnership';
    case Support = 'support';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::CreativeQuote => 'Devis Creative',
            self::Training => 'Inscription à une formation',
            self::Booking => 'Réservation Sawa',
            self::Partnership => 'Partenariat',
            self::Support => 'Support',
            self::Contact => 'Contact général',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t): array => [$t->value => $t->label()])->all();
    }
}
