<?php

namespace App\Enums;

/** CDC 9.2: how a Creative project is followed and validated. */
enum TrackingMode: string
{
    case LightPreview = 'light_preview';
    case ExternalLink = 'external_link';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::LightPreview => 'Aperçu léger et validation par lien',
            self::ExternalLink => 'Lien externe',
            self::Offline => 'WhatsApp ou email',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->label()])->all();
    }
}
