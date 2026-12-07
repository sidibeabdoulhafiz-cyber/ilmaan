<?php

namespace App\Enums;

/** CDC 9.4: a booking request, its quote, then the deposit that confirms it. */
enum BookingStatus: string
{
    case Requested = 'requested';
    case Quoted = 'quoted';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Demande reçue',
            self::Quoted => 'Devis en cours',
            self::Confirmed => 'Confirmée',
            self::Declined => 'Refusée',
            self::Cancelled => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Quoted => 'info',
            self::Confirmed => 'success',
            self::Declined, self::Cancelled => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Quoted;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
