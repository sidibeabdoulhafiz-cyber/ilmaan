<?php

namespace App\Enums;

/** The six legal pages of CDC 6.1, each with a fixed address. */
enum LegalPageKey: string
{
    case Privacy = 'privacy';
    case DataUse = 'data_use';
    case TermsOfUse = 'terms_of_use';
    case LegalNotice = 'legal_notice';
    case Cookies = 'cookies';
    case TermsOfSale = 'terms_of_sale';

    public function label(): string
    {
        return match ($this) {
            self::Privacy => 'Politique de confidentialité',
            self::DataUse => 'Utilisation des données',
            self::TermsOfUse => 'Conditions d’utilisation',
            self::LegalNotice => 'Mentions légales',
            self::Cookies => 'Politique de cookies',
            self::TermsOfSale => 'Conditions de vente',
        };
    }

    /** Short label for the footer. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Privacy => 'Confidentialité',
            self::DataUse => 'Données personnelles',
            self::TermsOfUse => 'Conditions d’utilisation',
            self::LegalNotice => 'Mentions légales',
            self::Cookies => 'Cookies',
            self::TermsOfSale => 'Conditions de vente',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Privacy => 'confidentialite',
            self::DataUse => 'donnees-personnelles',
            self::TermsOfUse => 'conditions-utilisation',
            self::LegalNotice => 'mentions-legales',
            self::Cookies => 'cookies',
            self::TermsOfSale => 'conditions-de-vente',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->slug() === $slug) {
                return $case;
            }
        }

        return null;
    }

    /** Route constraint matching the six addresses. */
    public static function slugPattern(): string
    {
        return implode('|', array_map(fn (self $case) => $case->slug(), self::cases()));
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
