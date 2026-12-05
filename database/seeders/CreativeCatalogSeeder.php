<?php

namespace Database\Seeders;

use App\Enums\TrackingMode;
use App\Models\AppSetting;
use App\Models\BriefTemplate;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\PackCategory;
use Illuminate\Database\Seeder;

/**
 * ILMAAN Creative packs and services, from the owner's visuals (docs/CONTENT_SOURCES.md).
 * Starting values only (firstOrCreate): what is edited in the admin is never overwritten.
 * Prices are not known yet: TODO(owner) Q03 — packs show "sur devis" until filled in the admin.
 */
class CreativeCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $creative = Entity::query()->where('slug', 'creative')->first();
        if ($creative === null) {
            return;
        }

        $packs = [
            ['Starter', 'starter', 'Un logo professionnel, prêt à utiliser.', '5 à 7 jours', 7, 2, 2],
            ['Essentiel', 'essentiel', 'Une identité complète et cohérente partout.', '10 à 14 jours', 14, 3, 3],
            ['Premium', 'premium', 'Une marque pensée, avec son univers graphique.', '3 à 4 semaines', 20, 3, 3], // revisions to confirm (Q26)
            ['Signature', 'signature', 'Un système de marque complet, avec accompagnement.', '5 à 8 semaines', 40, 3, 3], // revisions to confirm (Q26)
        ];

        $branding = $this->category($creative, 'branding', 'Branding et identité visuelle', 'Quatre niveaux d’accompagnement pour votre marque.', 0,
            ['logo', 'charte-graphique', 'identite-complete']);

        foreach ($packs as $i => [$name, $slug, $tagline, $delivery, $days, $logos, $revisions]) {
            Pack::query()->firstOrCreate(['entity_id' => $creative->id, 'slug' => $slug], [
                'pack_category_id' => $branding->id,
                // The brief a chosen pack opens directly, read from its promise: a logo, or a full identity (D026).
                'brief_template_id' => BriefTemplate::query()->where('entity_id', $creative->id)->where('slug', $slug === 'starter' ? 'logo' : 'identite-complete')->value('id'),
                'name' => $name,
                'tagline' => $tagline,
                'features' => null, // detailed deliverables: TODO(owner) Q03
                'price' => null,    // TODO(owner) Q03
                'delivery_label' => $delivery,
                'delivery_days' => $days,
                'logo_proposals' => $logos,
                'revisions_included' => $revisions,
                'tracking_mode' => TrackingMode::LightPreview,
                'is_featured' => $slug === 'essentiel',
                'is_published' => true,
                'sort_order' => $i,
            ]);
        }

        // Owner's "Packs infographie spécial tournoi" visual (05/12/2026): names, prices, contents and volumes as given.
        // Delivery time not given (left empty); revisions: CDC 6.3 default, to confirm (Q43).
        $tournament = $this->category($creative, 'tournoi', 'Infographie spécial tournoi', 'Choisissez le pack adapté à votre tournoi.', 1, ['tournoi']);
        $tournamentPacks = [
            ['Starter', 'tournoi-starter', 70000, '15 créations maximum', [
                'Affiche officielle du tournoi', 'Affiche de lancement (match d’ouverture)', 'Poules du tournoi',
                '5 visuels importants au choix du promoteur',
            ]],
            ['Dynamique', 'tournoi-dynamique', 150000, '60 créations maximum', [
                'Affiche officielle du tournoi', 'Affiche de lancement (match d’ouverture)', 'Poules du tournoi',
                'Poules et calendrier des matchs de poules', 'Classement des poules', '10 visuels importants au choix du promoteur',
            ]],
            ['Premium', 'tournoi-premium', 300000, '100 créations maximum', [
                'Affiche officielle du tournoi', 'Affiche de lancement (match d’ouverture)', '10 visuels sponsors', 'Poules du tournoi',
                'Poules et calendrier des matchs de poules', 'Classement des poules', '16 fiches équipes',
                'Visuels pour chaque journée et la finale', '5 visuels importants au choix du promoteur',
            ]],
            ['Royal', 'tournoi-royal', 500000, '150 créations maximum', [
                'Logo du tournoi (création et version vectorisée)', 'Affiche officielle du tournoi', 'Affiche de lancement (match d’ouverture)',
                'Visuels sponsors', 'Poules du tournoi', 'Classement des poules', '10 visuels importants au choix du promoteur',
                'Fiches équipes et fiches joueurs stars', 'Visuels pour tous les matchs du tournoi', 'Teaser vidéo animé',
                'Visuels de la cérémonie des trophées et des prix individuels', 'Bonus : maquette de t-shirts ou de trophées',
            ]],
        ];
        foreach ($tournamentPacks as $i => [$name, $slug, $price, $volume, $features]) {
            Pack::query()->firstOrCreate(['entity_id' => $creative->id, 'slug' => $slug], [
                'pack_category_id' => $tournament->id,
                'name' => $name,
                'tagline' => null,
                'features' => $features,
                'volume_label' => $volume,
                'price' => $price,
                'tracking_mode' => TrackingMode::LightPreview,
                'is_published' => true,
                'sort_order' => $i,
            ]);
        }

        $settings = [
            'services' => [
                'label' => 'Nos services',
                'title' => 'Ce que nous créons',
                'title_accent' => 'pour votre marque',
                'items' => [
                    ['title' => 'Direction artistique', 'text' => 'Conception et cohérence de l’univers visuel d’un projet ou d’un événement.'],
                    ['title' => 'Identité visuelle et branding', 'text' => 'Logo, charte graphique, couleurs, typographies et déclinaisons.'],
                    ['title' => 'Design graphique', 'text' => 'Affiches, flyers, brochures, présentations et supports promotionnels.'],
                    ['title' => 'Communication digitale', 'text' => 'Contenus visuels pour les réseaux sociaux et les campagnes digitales.'],
                    ['title' => 'Communication événementielle', 'text' => 'Identité visuelle, affiches, supports et habillage graphique pour vos événements.'],
                    ['title' => 'Production de contenus', 'text' => 'Contenus visuels et vidéo adaptés aux différents formats digitaux.'],
                    ['title' => 'Motion design et vidéo', 'text' => 'Animations graphiques, vidéos promotionnelles, Reels et contenus dynamiques.'],
                    ['title' => 'UI/UX et web design', 'text' => 'Maquettes, interfaces et expériences digitales.'],
                ],
            ],
            'packs_section' => [
                'label' => 'Packs',
                'title' => 'Nos packs',
                'title_accent' => 'pour chaque type de projet',
                'volume' => 'Volume',
                'other' => 'Autres packs',
                'price_on_quote' => 'Tarif sur devis',
                'delivery' => 'Délai',
                'logos' => 'Logo',
                'logos_unit' => 'propositions',
                'revisions' => 'Révisions incluses',
                'featured' => 'Recommandé', // advice, not a sales statistic (no data yet)
                'cta' => 'Choisir ce pack',
                'details' => 'Voir le détail',
            ],
        ];

        foreach ($settings as $key => $value) {
            AppSetting::query()->firstOrCreate(['entity_id' => $creative->id, 'key' => $key], ['group' => 'content', 'value' => $value]);
        }
    }

    /** @param  array<int, string>  $briefSlugs  questionnaires offered after choosing a pack of this category */
    private function category(Entity $entity, string $slug, string $name, string $tagline, int $order, array $briefSlugs): PackCategory
    {
        $category = PackCategory::query()->firstOrCreate(
            ['entity_id' => $entity->id, 'slug' => $slug],
            ['name' => $name, 'tagline' => $tagline, 'sort_order' => $order],
        );
        $category->briefTemplates()->syncWithoutDetaching(
            BriefTemplate::query()->where('entity_id', $entity->id)->whereIn('slug', $briefSlugs)->pluck('id'),
        );

        return $category;
    }
}
