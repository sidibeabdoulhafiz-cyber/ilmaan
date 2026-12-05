<?php

namespace App\Support;

use App\Models\Entity;
use Illuminate\Support\Collection;

/**
 * JSON-LD graph shared by every public page (CDC 2.1 and 5): the group is an Organization with its entities as
 * subOrganization; each entity is an Organization with ILMAAN as parentOrganization and its own sameAs links.
 * Only values filled in the admin are emitted: nothing is invented.
 */
final class StructuredData
{
    /**
     * @param  Collection<int, Entity>  $entities
     * @param  array<int, array{0: string, 1: string}>  $breadcrumbs  [label, url] pairs, home first
     * @return array<string, mixed>
     */
    public static function graph(Entity $entity, EntitySettings $settings, Entity $portal, Collection $entities, array $breadcrumbs = []): array
    {
        $graph = [];
        $portalId = url('/').'#organization';

        if ($entity->is($portal)) {
            $graph[] = array_filter([
                ...self::organization($entity, $settings, $portalId),
                'subOrganization' => $entities->reject(fn (Entity $e) => $e->is_portal)
                    ->map(fn (Entity $e) => ['@type' => 'Organization', 'name' => $e->name, 'url' => url($e->publicPath())])
                    ->values()->all() ?: null,
            ]);
            $graph[] = [
                '@type' => 'WebSite',
                '@id' => url('/').'#website',
                'name' => $entity->name,
                'url' => url('/'),
                'inLanguage' => 'fr',
                'publisher' => ['@id' => $portalId],
            ];
        } else {
            $graph[] = [
                ...self::organization($entity, $settings, url($entity->publicPath()).'#organization'),
                'parentOrganization' => ['@type' => 'Organization', '@id' => $portalId, 'name' => $portal->name, 'url' => url('/')],
            ];
        }

        if ($local = self::localBusiness($entity, $settings)) {
            $graph[] = $local;
        }

        if (count($breadcrumbs) > 1) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($breadcrumbs)->values()->map(fn (array $crumb, int $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1],
                ])->all(),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /** @return array<string, mixed> */
    private static function organization(Entity $entity, EntitySettings $settings, string $id): array
    {
        $contacts = (array) $settings->get('contacts', []);
        $sameAs = collect($settings->list('socials'))->pluck('url')->filter(fn ($url) => is_string($url) && str_starts_with($url, 'https://'))->values()->all();

        return array_filter([
            '@type' => 'Organization',
            '@id' => $id,
            'name' => $entity->name,
            'url' => url($entity->publicPath()),
            'logo' => self::absolute($settings->get('header.logo')),
            'description' => $settings->get('seo.description') ?: $settings->get('signature'),
            'email' => $contacts['email'] ?? null,
            'telephone' => ((array) ($contacts['phones'] ?? []))[0] ?? null,
            'sameAs' => $sameAs ?: null,
        ]);
    }

    /**
     * CDC 5 local SEO: only when an address is filled in the admin (contacts.address).
     *
     * @return array<string, mixed>|null
     */
    private static function localBusiness(Entity $entity, EntitySettings $settings): ?array
    {
        $address = (array) $settings->get('contacts.address', []);
        if (blank($address['street'] ?? null) || blank($address['city'] ?? null)) {
            return null;
        }

        return array_filter([
            '@type' => 'LocalBusiness',
            'name' => $entity->name,
            'url' => url($entity->publicPath()),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $address['street'],
                'addressLocality' => $address['city'],
                'addressCountry' => $address['country'] ?? 'CI',
            ]),
            'openingHours' => self::openingHours($settings),
            'hasMap' => $settings->get('contacts.map_url') ?: null,
        ]);
    }

    /** "Mo-Fr 08:00-18:00" from the three plain choices of the admin, or the older free text. */
    private static function openingHours(EntitySettings $settings): ?string
    {
        $hours = (array) $settings->get('contacts.hours', []);
        $days = $hours['days'] ?? null;
        $opens = $hours['opens'] ?? null;
        $closes = $hours['closes'] ?? null;
        if (in_array($days, ['Mo-Fr', 'Mo-Sa', 'Mo-Su'], true) && is_string($opens) && is_string($closes)
            && preg_match('/^\d{2}:\d{2}$/', $opens) && preg_match('/^\d{2}:\d{2}$/', $closes) && $opens < $closes) {
            return $days.' '.$opens.'-'.$closes;
        }
        $legacy = $settings->get('contacts.opening_hours');

        return is_string($legacy) && $legacy !== '' ? $legacy : null;
    }

    /** Relative path or absolute https URL -> absolute URL; anything else is dropped. */
    public static function absolute(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return str_starts_with($value, 'https://') ? $value : (str_starts_with($value, '/') ? url($value) : null);
    }
}
