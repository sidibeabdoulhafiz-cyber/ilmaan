<?php

namespace App\Enums;

/** CDC 9.2 Kanban columns, in order. */
enum ProjectStageKey: string
{
    case BriefValidated = 'brief_validated';
    case Research = 'research';
    case CreativeDirections = 'creative_directions';
    case Revisions = 'revisions';
    case Finalisation = 'finalisation';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::BriefValidated => 'Brief validé',
            self::Research => 'Recherche',
            self::CreativeDirections => 'Pistes créatives',
            self::Revisions => 'Révisions',
            self::Finalisation => 'Finalisation',
            self::Delivery => 'Livraison',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
