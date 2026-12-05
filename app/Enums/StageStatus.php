<?php

namespace App\Enums;

enum StageStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case AwaitingClient = 'awaiting_client';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À venir',
            self::InProgress => 'En cours',
            self::AwaitingClient => 'En attente de votre avis',
            self::ChangesRequested => 'Modification demandée',
            self::Approved => 'Validée',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
