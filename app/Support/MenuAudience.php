<?php

namespace App\Support;

use App\Models\PartnerProfile;
use App\Models\User;

/**
 * CDC 6 « Navigation »: who sees a menu link. Each entity has its own menus, so the branch is already chosen;
 * this adds the role (D059).
 */
final class MenuAudience
{
    /** @var array<string, string> */
    public const PUBLIC_OPTIONS = [
        'all' => 'Tout le monde',
        'guests' => 'Visiteurs non connectés',
        'clients' => 'Clients connectés',
        'partners' => 'Partenaires actifs',
        'nobody' => 'Personne (lien masqué)',
    ];

    /** @var array<string, string> */
    public const CLIENT_OPTIONS = [
        'all' => 'Tous les clients',
        'partners' => 'Partenaires actifs',
        'non_partners' => 'Clients non partenaires',
        'nobody' => 'Personne (lien masqué)',
    ];

    /** @var array<string, string> icons offered for the client bottom bar */
    public const ICONS = [
        'home' => 'Maison',
        'layers' => 'Projets',
        'brief' => 'Document',
        'wallet' => 'Porte-monnaie',
        'chat' => 'Message',
        'user' => 'Profil',
        'bell' => 'Cloche',
        'heart' => 'Cœur',
        'clock' => 'Horloge',
        'link' => 'Lien',
        'download' => 'Téléchargement',
    ];

    /**
     * Keeps the links the visitor may see; a link without a choice is shown to everyone.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function filter(array $items, ?User $user): array
    {
        $isPartner = null;
        $partner = function () use ($user, &$isPartner): bool {
            return $isPartner ??= $user !== null && PartnerProfile::activeFor($user->id) !== null;
        };

        return array_values(array_filter(
            array_filter($items, 'is_array'),
            fn (array $item): bool => match ($item['audience'] ?? 'all') {
                'guests' => $user === null,
                'clients' => $user !== null,
                'partners' => $partner(),
                'non_partners' => $user !== null && ! $partner(),
                'nobody' => false, // kept in the admin, shown to no one
                default => true,
            },
        ));
    }
}
