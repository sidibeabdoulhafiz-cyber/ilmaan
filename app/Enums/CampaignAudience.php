<?php

namespace App\Enums;

/** CDC 13.1: who receives a campaign (among contacts who accepted messages). */
enum CampaignAudience: string
{
    case All = 'all';
    case Clients = 'clients';
    case Prospects = 'prospects';
    case Partners = 'partners';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Tous les inscrits',
            self::Clients => 'Clients (au moins un paiement)',
            self::Prospects => 'Prospects (aucun paiement)',
            self::Partners => 'Partenaires',
            self::Manual => 'Sélection manuelle',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
