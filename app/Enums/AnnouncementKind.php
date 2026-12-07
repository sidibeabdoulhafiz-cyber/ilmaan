<?php

namespace App\Enums;

/** CDC 6: where an announcement appears. */
enum AnnouncementKind: string
{
    case TopBar = 'top_bar';
    case Popup = 'popup';
    case HeroBanner = 'hero_banner';
    case BottomBar = 'bottom_bar';
    case HeaderBadge = 'header_badge';

    public function label(): string
    {
        return match ($this) {
            self::TopBar => 'Barre tout en haut',
            self::Popup => 'Fenêtre (popup)',
            self::HeroBanner => 'Bannière d’offre sous le menu',
            self::BottomBar => 'Bandeau fixe en bas (mobile)',
            self::HeaderBadge => 'Badge d’actualité dans l’en-tête',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $kind) => [$kind->value => $kind->label()])->all();
    }
}
