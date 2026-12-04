<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'À payer',
            self::Paid => 'Payée',
            self::Cancelled => 'Annulée',
        };
    }

    public function isPayable(): bool
    {
        return $this === self::Unpaid;
    }
}
