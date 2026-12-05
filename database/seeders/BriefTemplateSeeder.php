<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\BriefTemplate;
use App\Models\Entity;
use Illuminate\Database\Seeder;

/**
 * CDC 8.2 starter templates, kept short (owner, 05/12/2026): only what the designer cannot start without.
 * References, constraints and anything else go in the last free question. Everything stays editable in the admin.
 */
class BriefTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $creative = Entity::query()->where('slug', 'creative')->first();
        if ($creative === null) {
            return;
        }

        foreach (array_values(self::templates()) as $i => [$slug, $name, $description, $questions]) {
            $template = BriefTemplate::query()->firstOrCreate(
                ['entity_id' => $creative->id, 'slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_active' => true, 'sort_order' => $i],
            );
            if (! $template->wasRecentlyCreated) {
                continue; // Never overwrite edits made in the admin.
            }
            foreach ($questions as $order => $q) {
                $template->questions()->create(self::attributes($q, $order));
            }
        }
    }

    /**
     * Each question: [section, type, name, label, required, help, options, example, conditions].
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: list<array<int, mixed>>}>
     */
    public static function templates(): array
    {
        $brand = [
            ['Votre projet', 'text', 'company_name', 'Comment s’appelle votre entreprise ou votre projet ?', true],
            ['Votre projet', 'textarea', 'activity', 'Que faites-vous, et pour qui ?', true, 'Vos produits ou services et vos clients, en quelques phrases.', null, 'Des jus naturels livrés aux jeunes actifs d’Abidjan.'],
        ];

        return [
            'logo' => ['logo', 'Logo', 'Un logo clair et mémorable.', [
                ...$brand,
                ['Votre logo', 'text', 'logo_text', 'Quel texte exact doit apparaître dans le logo ?', true, 'Le nom, avec la bonne orthographe et les majuscules.', null, 'Maison Awa'],
                ['Votre logo', 'select', 'has_logo', 'Avez-vous déjà un logo ?', true, null, ['Oui', 'Non']],
                ['Votre logo', 'file', 'current_logo', 'Envoyez votre logo actuel', false, 'Image ou PDF.', null, null, [['field' => 'has_logo', 'values' => ['Oui']]]],
                ...self::look(),
                ...self::closing(),
            ]],
            'charte-graphique' => ['charte-graphique', 'Charte graphique', 'Les règles qui rendent votre marque cohérente.', [...$brand, ...self::look(), ...self::closing()]],
            'identite-complete' => ['identite-complete', 'Identité complète', 'Logo, charte et déclinaisons.', [...$brand, ...self::look(), ...self::closing()]],
            'reseaux-sociaux' => ['reseaux-sociaux', 'Visuel réseaux sociaux', 'Publications et campagnes.', [
                ...$brand,
                ['Vos visuels', 'multiselect', 'platforms', 'Sur quels réseaux ?', true, null, ['Facebook', 'Instagram', 'TikTok', 'LinkedIn', 'WhatsApp', 'X']],
                ['Vos visuels', 'text', 'quantity', 'Combien de visuels ?', false, null, null, '10 publications par mois'],
                ...self::closing(),
            ]],
            'affiche' => ['affiche', 'Affiche', 'Affiche, flyer ou visuel d’événement.', [
                ['Votre affiche', 'textarea', 'poster_content', 'Quelles informations doivent figurer sur l’affiche ?', true, 'Titre, date, lieu, prix, contacts…', null, 'Concert du 14 février, Palais de la culture, 20 h'],
                ['Votre affiche', 'select', 'poster_format', 'Format', false, null, ['A3', 'A2', 'Format réseaux sociaux', 'Je ne sais pas']],
                ...self::closing(),
            ]],
            // Owner's tournament packs (05/12/2026): only what the tournament visuals need.
            'tournoi' => ['tournoi', 'Tournoi', 'Affiches, poules, classements et visuels de votre tournoi.', [
                ['Votre tournoi', 'text', 'tournament_name', 'Quel est le nom exact du tournoi ?', true, null, null, 'Tournoi de la Paix 2026'],
                ['Votre tournoi', 'text', 'discipline', 'Quelle discipline ?', true, null, null, 'Football, basket, maracana…'],
                ['Votre tournoi', 'text', 'dates', 'Quand et où se déroule-t-il ?', true, null, null, 'Du 3 au 18 août 2026, stade municipal de Yopougon'],
                ['Identité du tournoi', 'select', 'has_tournament_logo', 'Le tournoi a-t-il déjà un logo ?', true, null, ['Oui', 'Non']],
                ['Identité du tournoi', 'file', 'tournament_logo', 'Envoyez le logo du tournoi', false, 'Image ou PDF.', null, null, [['field' => 'has_tournament_logo', 'values' => ['Oui']]]],
                ['Identité du tournoi', 'textarea', 'sponsors', 'Quels sponsors faut-il mettre en avant ?', false, 'Leurs noms ; vous pourrez envoyer leurs logos ensuite.'],
                ...self::closing(),
            ]],
            'autre' => ['autre', 'Autre projet', 'Décrivez librement votre besoin.', [
                ['Votre projet', 'textarea', 'need', 'Quel est votre besoin ?', true],
                ...self::closing(),
            ]],
        ];
    }

    /**
     * @param  array<int, mixed>  $q
     * @return array<string, mixed>
     */
    public static function attributes(array $q, int $order): array
    {
        return [
            'section' => $q[0], 'type' => FieldType::from($q[1]), 'name' => $q[2], 'label' => $q[3],
            'is_required' => $q[4], 'help' => $q[5] ?? null, 'options' => $q[6] ?? null,
            'example' => $q[7] ?? null, 'conditions' => $q[8] ?? null, 'sort_order' => $order,
        ];
    }

    /** @return list<array<int, mixed>> */
    private static function look(): array
    {
        return [
            ['Style', 'cards', 'style', 'Quels styles vous attirent ?', false, 'Touchez une ou plusieurs cartes.', ['Minimaliste', 'Moderne', 'Classique', 'Artisanal', 'Géométrique', 'Illustré']],
            ['Style', 'text', 'colors_wanted', 'Des couleurs souhaitées, ou à éviter ?', false, null, null, 'Vert et orange, pas de rouge'],
        ];
    }

    /**
     * Pack and deadline, then one free question. The pack is skipped when the client came from a pack.
     *
     * @return list<array<int, mixed>>
     */
    private static function closing(): array
    {
        return [
            ['Pack et délai', 'pack', 'pack', 'Quel pack vous intéresse ?', false, 'Facultatif : nous vous conseillerons.'],
            ['Pack et délai', 'date', 'deadline', 'Pour quand en avez-vous besoin ?', false],
            ['Pour finir', 'textarea', 'constraints', 'Autre chose à nous dire ?', false, 'Une marque que vous aimez, un lien, une contrainte…'],
        ];
    }
}
