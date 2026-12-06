<?php

namespace App\Enums;

/** CDC 13.1: the send log, one line per recipient and run. */
enum RecipientStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'À envoyer',
            self::Sent => 'Envoyé',
            self::Failed => 'Échec',
            self::Skipped => 'Non envoyé',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
