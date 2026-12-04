<?php

namespace App\Enums;

enum InvoiceKind: string
{
    case Deposit = 'deposit';
    case Balance = 'balance';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Acompte',
            self::Balance => 'Solde',
            self::Full => 'Paiement total',
        };
    }
}
