<?php

namespace App\Support;

/**
 * Permission matrix: action x resource (CDC 3.1). New resources are added here as modules arrive.
 */
final class Permissions
{
    /** @var array<int, string> */
    public const ACTIONS = ['view', 'create', 'update', 'delete', 'publish', 'export'];

    /** @var array<string, string> */
    public const RESOURCES = [
        'entities' => 'Entités',
        'settings' => 'Réglages et contenus',
        'waitlist' => 'Listes d’attente',
        'packs' => 'Packs',
        'forms' => 'Formulaires et demandes',
        'briefs' => 'Briefs',
        'projects' => 'Projets',
        'portfolio' => 'Portfolio',
        'legal' => 'Pages légales',
        'seo' => 'Référencement et redirections',
        'quotes' => 'Devis',
        'invoices' => 'Factures',
        'payments' => 'Paiements et frais',
        'users' => 'Utilisateurs',
        'roles' => 'Rôles',
        'courses' => 'Formations et sessions',
        'products' => 'Produits numériques',
        'referrals' => 'Parrainage, partenaires et crédit',
        'campaigns' => 'Emailing, notifications et campagnes',
        'posts' => 'Conseils (blog)',
        'bookings' => 'Espaces et réservations',
    ];

    /** @var array<string, string> */
    public const ACTION_LABELS = [
        'view' => 'Voir', 'create' => 'Créer', 'update' => 'Modifier',
        'delete' => 'Supprimer', 'publish' => 'Publier', 'export' => 'Exporter',
    ];

    /** Sensitive resources reserved to the administrator by default. */
    public const SENSITIVE = ['users', 'roles', 'payments', 'referrals'];

    /** @return array<int, string> */
    public static function all(): array
    {
        return self::for(array_keys(self::RESOURCES), self::ACTIONS);
    }

    /**
     * @param  array<int, string>  $resources
     * @param  array<int, string>  $actions
     * @return array<int, string>
     */
    public static function for(array $resources, array $actions): array
    {
        $names = [];
        foreach ($resources as $resource) {
            foreach ($actions as $action) {
                $names[] = $resource.'.'.$action;
            }
        }

        return $names;
    }
}
