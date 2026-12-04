<?php

namespace Database\Seeders;

use App\Enums\TrackingMode;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\Pack;
use Illuminate\Database\Seeder;

/**
 * ILMAAN Creative packs and services, from the owner's visuals (docs/CONTENT_SOURCES.md).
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

        foreach ($packs as $i => [$name, $slug, $tagline, $delivery, $days, $logos, $revisions]) {
            Pack::query()->updateOrCreate(['entity_id' => $creative->id, 'slug' => $slug], [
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
                'title' => 'Branding et identité visuelle',
                'title_accent' => 'quatre niveaux d’accompagnement',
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
            AppSetting::query()->updateOrCreate(['entity_id' => $creative->id, 'key' => $key], ['group' => 'content', 'value' => $value]);
        }
    }
}
