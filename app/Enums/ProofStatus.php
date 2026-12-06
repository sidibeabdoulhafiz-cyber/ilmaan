<?php

namespace App\Enums;

/** CDC 12, plan B: where a transfer receipt stands. */
enum ProofStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À vérifier',
            self::Approved => 'Accepté',
            self::Rejected => 'Refusé',
        };
    }
}
