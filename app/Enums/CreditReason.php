<?php

namespace App\Enums;

/** Why a line was written in the credit ledger (CDC 11.2). */
enum CreditReason: string
{
    case ReferralReward = 'referral_reward';
    case InvoicePayment = 'invoice_payment';
    case Expiry = 'expiry';
    case InvoiceCancelled = 'invoice_cancelled';
    case Loyalty = 'loyalty';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::ReferralReward => 'Récompense de parrainage',
            self::InvoicePayment => 'Paiement d’une facture',
            self::Expiry => 'Crédit expiré',
            self::InvoiceCancelled => 'Crédit rendu (facture annulée)',
            self::Loyalty => 'Fidélité : crédit après un paiement',
            self::Adjustment => 'Ajustement par l’équipe',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
