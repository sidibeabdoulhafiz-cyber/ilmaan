<?php

namespace App\Enums;

/** CDC 9.2: answers a client can give on a stage. */
enum ProjectDecisionType: string
{
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Validé',
            self::ChangesRequested => 'Modification demandée',
            self::Rejected => 'Refusé',
        };
    }

    /** A request for changes or a refusal consumes one revision. */
    public function consumesRevision(): bool
    {
        return $this !== self::Approved;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
