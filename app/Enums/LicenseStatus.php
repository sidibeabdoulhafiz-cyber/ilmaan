<?php

namespace App\Enums;

enum LicenseStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de paiement',
            self::Active => 'Active',
            self::Revoked => 'Révoquée',
        };
    }
}
