<?php

namespace App\Support;

/** Paths an entity slug may never take (they belong to the platform). */
final class ReservedSlugs
{
    /** @var array<int, string> */
    public const ALL = [
        'admin', 'guide-utilisation', 'apercu', 'espace', 'connexion', 'inscription', 'deconnexion', 'mot-de-passe-oublie',
        'reinitialiser-mot-de-passe', 'up', 'livewire', 'storage', 'build', 'filament', 'api',
        'sitemap', 'robots', 'favicon', 'offline', 'manifest', 'media', 'validation', 'webhooks', 'portfolio', 'sitemaps', 'certificats', 'icones', 'hors-ligne', 'annonces',
        'confidentialite', 'donnees-personnelles', 'conditions-utilisation', 'mentions-legales', 'cookies', 'conditions-de-vente',
    ];
}
