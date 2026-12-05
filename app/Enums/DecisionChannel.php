<?php

namespace App\Enums;

/** CDC 9.2 history: where the client's answer came from. */
enum DecisionChannel: string
{
    case Platform = 'platform';
    case Link = 'link';
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Platform => 'Espace client',
            self::Link => 'Lien de validation',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Email',
        };
    }

    /**
     * Channels the team records by hand.
     *
     * @return array<string, string>
     */
    public static function manualOptions(): array
    {
        return [self::WhatsApp->value => self::WhatsApp->label(), self::Email->value => self::Email->label()];
    }
}
