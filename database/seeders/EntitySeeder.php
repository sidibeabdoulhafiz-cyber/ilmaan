<?php

namespace Database\Seeders;

use App\Enums\EntityStatus;
use App\Models\AppSetting;
use App\Models\Entity;
use Illuminate\Database\Seeder;

/**
 * Entities and their header / hero / footer / theme settings (CDC 2.1).
 * Texts come from the CDC and the owner's visuals (docs/CONTENT_SOURCES.md); they are editable in the admin.
 * Missing values (social links, legal pages, prices) are left empty: TODO(owner), see docs/OPEN_QUESTIONS.md.
 */
class EntitySeeder extends Seeder
{
    public function run(): void
    {
        $this->global([
            'signature' => 'ILMAAN : la connaissance au service de la recherche, de l’innovation et des solutions.', // Q24
            'labels' => [
                'skip_link' => 'Aller au contenu',
                'home' => 'Accueil',
                'main_menu' => 'Menu principal',
                'account' => 'Espace client',
                'group_switcher' => 'Groupe ILMAAN',
                'our_entities' => 'Nos entités',
                'group_member' => 'Une entité du groupe ILMAAN',
                'contact' => 'Contact',
                'coming_soon' => 'Bientôt',
            ],
            'client' => [
                'nav' => [
                    ['label' => 'Accueil', 'url' => '/espace'],
                    ['label' => 'Projets', 'url' => '/espace/projets'],
                    ['label' => 'Briefs', 'url' => '/espace/briefs'],
                    ['label' => 'Paiements', 'url' => '/espace/factures'],
                    ['label' => 'Formations', 'url' => '/espace/formations'],
                    // Messages and profile return with their modules (no link to a page that does not exist yet).
                ],
                'next_action_title' => 'Votre prochaine action',
                'empty_text' => 'Aucune action en attente pour le moment. Vos projets et paiements apparaîtront ici.',
            ],
            'billing' => ['deposit_percent' => 50, 'quote_validity_days' => 14], // CDC 12; editable (Q29)
            // CDC 6.3: client reminder after 3 days, previews kept 30 days after delivery. TODO(owner): link validity (Q35).
            'projects' => ['reminder_days' => 3, 'preview_retention_days' => 30, 'link_validity_days' => 14, 'delivery_retention_days' => 90, 'delivery_reminder_days' => 7], // delivery: proposal Q36
            'socials' => [], // TODO(owner): social links (Q15)
            'security' => ['code_validity_minutes' => 10, 'code_max_attempts' => 5, 'code_sends_per_hour' => 5], // CDC 4 and 13
            // CDC 4: referral safety delay of 7 days. TODO(owner): daily cap and review threshold (Q47).
            // CDC 11.4: every loyalty mechanism stays off until ILMAAN sets it (Q49).
            // CDC 4: 300 emails a day on the free plan; reserve, weekly cap and quiet hours are proposals (Q50).
            'emailing' => ['daily_limit' => 300, 'transactional_reserve' => 50, 'weekly_cap' => 2, 'quiet_start' => 21, 'quiet_end' => 8],
            'sms' => ['enabled' => false, 'sender_name' => null], // CDC 13: off by default (Q11)
            'manual_payment' => ['enabled' => false, 'accounts' => [], 'instructions' => null], // CDC 12 plan B: numbers to give (Q52)
            'loyalty' => ['cashback_enabled' => false, 'cashback_percent' => null, 'cashback_validity_days' => null, 'birthday_enabled' => false, 'birthday_percent' => null, 'birthday_validity_days' => 30],
            'referral' => ['enabled' => true, 'safety_days' => 7, 'daily_cap' => null, 'review_above' => null],
        ]);

        $portal = $this->entity('ILMAAN', 'ilmaan', EntityStatus::Active, 0, true, [
            'theme' => ['primary' => '#1d5eb8', 'primary-contrast' => '#ffffff', 'accent' => '#f39200', 'accent-contrast' => '#14181f', 'accent-text' => '#a35a00', 'surface-alt' => '#f4f5f7'], // brand colours (05/12/2026), D024
            'seo' => ['title' => 'ILMAAN — Groupe'],
            'header' => ['logo_text' => 'ILMAAN', 'menu' => [
                ['label' => 'Creative', 'url' => '/creative'],
                ['label' => 'Academy', 'url' => '/academy'],
                ['label' => 'Sawa', 'url' => '/sawa'],
                ['label' => 'Soft', 'url' => '/soft'],
            ]],
            'hero' => [
                'background' => 'aurora',
                'title' => 'ILMAAN : la connaissance au service de la recherche, de l’innovation et des solutions.',
                'mobile_title' => 'La connaissance au service des solutions.',
                'text' => 'Un groupe, quatre entités : le branding avec Creative, la formation avec Academy, les solutions numériques avec Soft et bientôt l’événementiel avec Sawa.',
                'cta' => ['label' => 'Découvrir nos entités', 'url' => '#entities-title'],
                'secondary_cta' => ['label' => 'Nous contacter', 'url' => '/formulaires/contact'],
            ],
            'sections' => [
                'entities_title' => 'Nos entités',
                'ai' => ['title' => 'ILMAAN et l’IA', 'text' => 'Nous utilisons l’IA là où elle fait gagner du temps, toujours sous le contrôle de nos équipes.'],
            ],
            'footer' => ['about' => 'ILMAAN réunit des activités de création, de formation et d’événementiel en Côte d’Ivoire.'],
        ]);

        $this->entity('ILMAAN Creative', 'creative', EntityStatus::Active, 1, false, [
            // Colours read from the owner's visuals, to confirm (Q08, Q17).
            'theme' => ['primary' => '#f39200', 'primary-contrast' => '#14181f', 'accent' => '#3fa535', 'accent-contrast' => '#14181f', 'accent-text' => '#2b7a24', 'surface-alt' => '#f4f5f7'], // brand colours (05/12/2026), D024
            'seo' => ['title' => 'ILMAAN Creative — Branding et identité visuelle'],
            'summary' => 'Agence de branding : logo, identité visuelle, design graphique et contenus.',
            'logo_band' => ['enabled' => true, 'position' => 'before_contact', 'split_by_type' => false, 'grayscale' => true], // CDC 6.5: shown once logos are published
            'header' => [
                'logo_text' => 'ILMAAN Creative',
                'menu' => [
                    ['label' => 'Packs', 'url' => '/creative#packs'],
                    ['label' => 'Services', 'url' => '/creative#services'],
                    ['label' => 'Portfolio', 'url' => '/creative/portfolio'],
                    ['label' => 'Demander un devis', 'url' => '/creative/formulaires/devis'],
                    ['label' => 'Contact', 'url' => '/creative#contact'],
                ],
                'cta' => ['label' => 'Démarrer mon brief', 'url' => '/creative/brief'],
            ],
            'hero' => [
                'background' => 'aurora',
                'title' => 'Branding et identité visuelle',
                'text' => 'Du logo au système de marque complet : quatre packs, de Starter à Signature, pour donner à votre marque une image claire et cohérente.',
                'cta' => ['label' => 'Démarrer mon brief', 'url' => '/creative/brief'],
                'secondary_cta' => ['label' => 'Voir les packs', 'url' => '/creative#packs'],
            ],
            // CDC 10: filter types and the fixed cover ratio, editable in the settings.
            'portfolio' => [
                'label' => 'Portfolio',
                'title' => 'Nos réalisations',
                'lead' => 'Des marques accompagnées du logo au système complet.',
                'categories' => ['Logo', 'Charte graphique', 'Affiche', 'Réseaux sociaux'],
                'cover_ratio' => '4/3',
                'empty' => 'Nos premières réalisations arrivent bientôt. En attendant, parlez-nous de votre projet.',
            ],
            'sections' => ['ai' => ['title' => 'ILMAAN et l’IA', 'text' => 'Nous utilisons l’IA pour explorer plus d’idées et gagner du temps. Chaque création est pensée, choisie et validée par nos designers.']],
            'contacts' => ['email' => 'contact.ilmaancreative@gmail.com', 'phones' => ['+225 01 73 34 63 78', '+225 01 42 51 23 47'], 'whatsapp' => '+225 07 16 64 05 78'], // whatsapp: confirmed by the owner 06/12/2026 (Q19)
            'footer' => [
                'about' => 'Direction artistique, identité visuelle, design graphique, communication digitale et événementielle, motion design et web design.',
                'columns' => [['title' => 'Creative', 'links' => [
                    ['label' => 'Nos packs', 'url' => '/creative#packs'],
                    ['label' => 'Nos services', 'url' => '/creative#services'],
                    ['label' => 'Portfolio', 'url' => '/creative/portfolio'],
                    ['label' => 'Démarrer mon brief', 'url' => '/creative/brief'],
                ]]],
            ],
        ]);

        $this->entity('ILMAAN Academy', 'academy', EntityStatus::Active, 2, false, [ // name and slug: Q14
            'theme' => ['primary' => '#3fa535', 'primary-contrast' => '#14181f', 'accent' => '#f39200', 'accent-contrast' => '#14181f', 'accent-text' => '#a35a00', 'surface-alt' => '#f4f5f7'], // brand colours (05/12/2026), D024
            'seo' => ['title' => 'ILMAAN Academy — Formations'],
            'summary' => 'Formations pratiques, dont l’intelligence artificielle, et produits numériques.',
            'logo_band' => ['enabled' => true, 'position' => 'before_contact', 'split_by_type' => false, 'grayscale' => true], // CDC 6.5: shown once logos are published
            'header' => [
                'logo_text' => 'ILMAAN Academy',
                'menu' => [['label' => 'Formations', 'url' => '/academy#formations'], ['label' => 'Sessions', 'url' => '/academy#sessions']],
                'cta' => ['label' => 'Voir les formations', 'url' => '/academy#formations'],
            ],
            'hero' => [
                'background' => 'aurora',
                'title' => 'Des formations pratiques pour avancer',
                'text' => 'Apprenez à utiliser l’intelligence artificielle et les bons outils dans votre activité.',
                'cta' => ['label' => 'Voir les formations', 'url' => '/academy#formations'],
            ],
            'sections' => ['ai' => ['title' => 'ILMAAN et l’IA', 'text' => 'Des formations pratiques pour comprendre et utiliser l’intelligence artificielle dans votre activité.']],
        ]);

        $this->entity('ILMAAN Sawa', 'sawa', EntityStatus::ComingSoon, 3, false, [
            'theme' => ['primary' => '#f39200', 'primary-contrast' => '#14181f', 'accent' => '#3fa535', 'accent-contrast' => '#14181f', 'accent-text' => '#2b7a24', 'surface-alt' => '#f4f5f7'], // brand colours (05/12/2026), D024
            'seo' => ['title' => 'ILMAAN Sawa — Bientôt'],
            'summary' => 'Complexe d’événements : espaces, hébergement et réservations.',
            'header' => ['logo_text' => 'ILMAAN Sawa'],
            'hero' => [
                'background' => 'aurora',
                'title' => 'ILMAAN Sawa arrive bientôt',
                'text' => 'Un complexe pour vos événements : espaces, hébergement et réservations.',
            ],
            'waitlist' => [
                'title' => 'Soyez prévenu de l’ouverture',
                'text' => 'Laissez votre email : nous vous écrirons dès l’ouverture des réservations.',
                'cta' => 'M’inscrire à la liste d’attente',
                'success' => 'Merci, votre inscription est enregistrée.',
            ],
        ]);

        // Given by the owner (05/12/2026): digital products (apps, SaaS, websites), open since 05/12/2026. Texts: Q42.
        $this->entity('ILMAAN Soft', 'soft', EntityStatus::Active, 4, false, [
            'theme' => ['primary' => '#1d5eb8', 'primary-contrast' => '#ffffff', 'accent' => '#3fa535', 'accent-contrast' => '#14181f', 'accent-text' => '#2b7a24', 'surface-alt' => '#f4f5f7'], // brand colours (05/12/2026), D024
            'seo' => ['title' => 'ILMAAN Soft — Applications, SaaS et sites web'],
            'summary' => 'Création de solutions numériques : applications, SaaS et sites web.',
            'header' => [
                'logo_text' => 'ILMAAN Soft',
                'menu' => [
                    ['label' => 'Réalisations', 'url' => '/soft/portfolio'],
                    ['label' => 'Contact', 'url' => '/soft#contact'],
                ],
                'cta' => ['label' => 'Parler de mon projet', 'url' => '/soft#contact'],
            ],
            'hero' => [
                'background' => 'aurora',
                'title' => 'Applications, SaaS et sites web',
                'text' => 'La création de solutions numériques, de l’idée à la mise en ligne.',
                'cta' => ['label' => 'Parler de mon projet', 'url' => '/soft#contact'],
                'secondary_cta' => ['label' => 'Voir nos réalisations', 'url' => '/soft/portfolio'],
            ],
            'portfolio' => [
                'label' => 'Réalisations',
                'title' => 'Des plateformes en ligne',
                'cover_ratio' => '16/10',
            ],
        ]);

        unset($portal);
    }

    /** @param  array<string, mixed>  $groups */
    private function global(array $groups): void
    {
        foreach ($groups as $key => $value) {
            // Starting values only: never overwrite what was edited in the admin.
            AppSetting::query()->firstOrCreate(['entity_id' => null, 'key' => $key], ['group' => 'global', 'value' => $value]);
        }
    }

    /** @param  array<string, mixed>  $groups */
    private function entity(string $name, string $slug, EntityStatus $status, int $order, bool $portal, array $groups): Entity
    {
        $entity = Entity::query()->firstOrCreate(['slug' => $slug], [
            'name' => $name, 'status' => $status, 'sort_order' => $order, 'is_portal' => $portal,
        ]);

        foreach ($groups as $key => $value) {
            AppSetting::query()->firstOrCreate(['entity_id' => $entity->id, 'key' => $key], ['group' => $key, 'value' => $value]);
        }

        return $entity;
    }
}
