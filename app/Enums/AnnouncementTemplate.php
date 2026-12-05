<?php

namespace App\Enums;

/** CDC 6: four ready-made models; choosing one fills the form, every field stays editable. */
enum AnnouncementTemplate: string
{
    case Flash = 'flash';
    case News = 'news';
    case Referral = 'referral';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Flash => 'Offre éclair avec compte à rebours',
            self::News => 'Nouveauté',
            self::Referral => 'Promotion de parrainage',
            self::Event => 'Événement ou inscription',
        };
    }

    /** @return array<string, mixed> Starting values, to be replaced by the real offer. */
    public function defaults(): array
    {
        return match ($this) {
            self::Flash => ['kind' => AnnouncementKind::Popup->value, 'title' => 'Offre éclair', 'text' => 'Profitez de l’offre avant la fin du compte à rebours.', 'button_label' => 'J’en profite', 'countdown' => true, 'tone' => 'primary', 'frequency' => 'session'],
            self::News => ['kind' => AnnouncementKind::TopBar->value, 'title' => 'Nouveau', 'text' => null, 'button_label' => 'Découvrir', 'countdown' => false, 'tone' => 'dark', 'frequency' => 'always'],
            self::Referral => ['kind' => AnnouncementKind::HeroBanner->value, 'title' => 'Parrainez un proche', 'text' => 'Partagez votre lien : vous êtes récompensés tous les deux.', 'button_label' => 'Parrainer', 'countdown' => false, 'tone' => 'accent', 'frequency' => 'daily'],
            self::Event => ['kind' => AnnouncementKind::BottomBar->value, 'title' => 'Inscriptions ouvertes', 'text' => null, 'button_label' => 'S’inscrire', 'countdown' => true, 'tone' => 'dark', 'frequency' => 'session'],
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $template) => [$template->value => $template->label()])->all();
    }
}
