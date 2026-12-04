<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En cours de vérification',
            self::Success => 'Réussi',
            self::Failed => 'Échoué',
            self::Expired => 'Expiré',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }
}
