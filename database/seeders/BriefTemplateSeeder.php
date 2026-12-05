<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\BriefTemplate;
use App\Models\Entity;
use Illuminate\Database\Seeder;

/**
 * CDC 8.2 starter templates (logo, charte, identité complète, réseaux sociaux, affiche, autre)
 * built on the CDC rubrics. Everything stays editable in the admin.
 */
class BriefTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $creative = Entity::query()->where('slug', 'creative')->first();
        if ($creative === null) {
            return;
        }

        $templates = [
            ['logo', 'Logo', 'Un logo clair et mémorable.', [
                ['Votre projet', 'text', 'logo_text', 'Quel texte exact doit apparaître dans le logo ?', true, 'Le nom, avec la bonne orthographe et les majuscules.', null, 'Maison Awa'],
                ['Votre projet', 'select', 'has_logo', 'Avez-vous déjà un logo ?', true, null, ['Oui', 'Non']],
                ['Votre projet', 'file', 'current_logo', 'Envoyez votre logo actuel', false, 'Image ou PDF.', null, null, [['field' => 'has_logo', 'values' => ['Oui']]]],
            ]],
            ['charte-graphique', 'Charte graphique', 'Les règles qui rendent votre marque cohérente.', []],
            ['identite-complete', 'Identité complète', 'Logo, charte et déclinaisons.', []],
            ['reseaux-sociaux', 'Visuel réseaux sociaux', 'Publications et campagnes.', [
                ['Votre projet', 'multiselect', 'platforms', 'Sur quels réseaux ?', true, null, ['Facebook', 'Instagram', 'TikTok', 'LinkedIn', 'WhatsApp', 'X']],
                ['Votre projet', 'text', 'quantity', 'Combien de visuels ?', false, null, null, '10 publications par mois'],
            ]],
            ['affiche', 'Affiche', 'Affiche, flyer ou visuel d’événement.', [
                ['Votre projet', 'textarea', 'poster_content', 'Quelles informations doivent figurer sur l’affiche ?', true, 'Titre, date, lieu, prix, contacts…', null, 'Concert du 14 février, Palais de la culture, 20 h'],
                ['Votre projet', 'select', 'poster_format', 'Format', false, null, ['A3', 'A2', 'Format réseaux sociaux', 'Je ne sais pas']],
            ]],
            // Owner's tournament packs (05/12/2026): the brief collects what the tournament visuals need.
            ['tournoi', 'Tournoi', 'Affiches, poules, classements et visuels de votre tournoi.', null],
            ['autre', 'Autre projet', 'Décrivez librement votre besoin.', [
                ['Votre projet', 'textarea', 'need', 'Quel est votre besoin ?', true],
            ]],
        ];

        foreach ($templates as $i => [$slug, $name, $description, $specific]) {
            $template = BriefTemplate::query()->firstOrCreate(
                ['entity_id' => $creative->id, 'slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_active' => true, 'sort_order' => $i],
            );
            if (! $template->wasRecentlyCreated) {
                continue; // Never overwrite edits made in the admin.
            }

            $questions = $specific === null ? self::tournamentQuestions() : [...$this->opening(), ...$specific, ...$this->common()];
            foreach ($questions as $order => $q) {
                $template->questions()->create([
                    'section' => $q[0], 'type' => FieldType::from($q[1]), 'name' => $q[2], 'label' => $q[3],
                    'is_required' => $q[4], 'help' => $q[5] ?? null, 'options' => $q[6] ?? null,
                    'example' => $q[7] ?? null, 'conditions' => $q[8] ?? null, 'sort_order' => $order,
                ]);
            }
        }
    }

    /**
     * Owner's tournament packs (05/12/2026): only what the tournament visuals need, no brand questions.
     * The pack and the budget are skipped when the client came from a pack.
     *
     * @return array<int, array<int, mixed>>
     */
    public static function tournamentQuestions(): array
    {
        return [
            ['Votre tournoi', 'text', 'organiser', 'Qui organise le tournoi ?', true, 'Club, association, entreprise ou personne.', null, 'Association sportive de Yopougon'],
            ['Votre tournoi', 'text', 'tournament_name', 'Quel est le nom exact du tournoi ?', true, null, null, 'Tournoi de la Paix 2026'],
            ['Votre tournoi', 'text', 'discipline', 'Quelle discipline ?', true, null, null, 'Football, basket, maracana…'],
            ['Votre tournoi', 'text', 'dates', 'Quelles sont les dates du tournoi ?', true, null, null, 'Du 3 au 18 août 2026'],
            ['Votre tournoi', 'text', 'venue', 'Où se déroule-t-il ?', false, null, null, 'Stade municipal de Yopougon'],
            ['Votre tournoi', 'text', 'teams', 'Combien d’équipes participent ?', false, null, null, '16 équipes'],
            ['Identité du tournoi', 'select', 'has_tournament_logo', 'Le tournoi a-t-il déjà un logo ?', true, null, ['Oui', 'Non']],
            ['Identité du tournoi', 'file', 'tournament_logo', 'Envoyez le logo du tournoi', false, 'Image ou PDF.', null, null, [['field' => 'has_tournament_logo', 'values' => ['Oui']]]],
            ['Identité du tournoi', 'text', 'colors_wanted', 'Quelles couleurs pour le tournoi ?', false, null, null, 'Vert et orange'],
            ['Identité du tournoi', 'textarea', 'sponsors', 'Quels sponsors faut-il mettre en avant ?', false, 'Leurs noms ; vous pourrez envoyer leurs logos ensuite.'],
            ['Références visuelles', 'url', 'reference_link', 'Un lien vers un visuel de tournoi que vous aimez', false],
            ['Références visuelles', 'file', 'reference_file', 'Une image de référence', false, 'Image ou PDF, 10 Mo maximum.'],
            ['Pack et délai', 'pack', 'pack', 'Quel pack vous intéresse ?', false, 'Facultatif : nous vous conseillerons.'],
            ['Pack et délai', 'date', 'deadline', 'Pour quand vous faut-il les premiers visuels ?', false],
            ['Contraintes', 'textarea', 'constraints', 'Contraintes ou informations utiles', false, 'Formats imposés, réseaux de diffusion, etc.'],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function opening(): array
    {
        return [
            ['Entreprise et activité', 'text', 'company_name', 'Comment s’appelle votre entreprise ou votre projet ?', true],
            ['Entreprise et activité', 'textarea', 'activity', 'Que faites-vous, en quelques phrases ?', true, 'Vos produits ou services, et ce qui vous distingue.', null, 'Nous vendons des jus naturels livrés à Abidjan.'],
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function common(): array
    {
        return [
            ['Cible', 'textarea', 'target', 'À qui vous adressez-vous ?', true, 'Âge, lieu, habitudes, attentes.', null, 'Jeunes actifs de 25 à 40 ans à Abidjan.'],
            ['Valeurs et ton', 'textarea', 'values', 'Quelles valeurs votre marque doit-elle exprimer ?', false, null, null, 'Confiance, proximité, qualité.'],
            ['Valeurs et ton', 'cards', 'tone', 'Quel ton vous ressemble ?', false, 'Touchez une ou plusieurs cartes.', ['Sérieux', 'Chaleureux', 'Audacieux', 'Élégant', 'Ludique', 'Engagé']],
            ['Style', 'cards', 'style', 'Quels styles vous attirent ?', false, 'Touchez une ou plusieurs cartes.', ['Minimaliste', 'Moderne', 'Classique', 'Artisanal', 'Géométrique', 'Illustré']],
            ['Couleurs', 'text', 'colors_wanted', 'Couleurs souhaitées', false, null, null, 'Vert et orange'],
            ['Couleurs', 'text', 'colors_avoided', 'Couleurs à éviter', false],
            ['Références visuelles', 'url', 'reference_link', 'Un lien vers une marque ou un visuel que vous aimez', false],
            ['Références visuelles', 'file', 'reference_file', 'Une image de référence', false, 'Image ou PDF, 10 Mo maximum.'],
            ['Concurrents', 'textarea', 'competitors', 'Qui sont vos concurrents ?', false, 'Noms ou liens, et ce que vous pensez de leur image.'],
            ['Supports d’usage', 'multiselect', 'supports', 'Où sera utilisée votre création ?', false, null, ['Réseaux sociaux', 'Site web', 'Cartes de visite', 'Affiches et flyers', 'Emballages', 'Enseigne', 'Vêtements']],
            ['Budget et délai', 'pack', 'pack', 'Quel pack vous intéresse ?', false, 'Facultatif : nous vous conseillerons.'],
            ['Budget et délai', 'budget', 'budget', 'Quel budget envisagez-vous (FCFA) ?', false],
            ['Budget et délai', 'date', 'deadline', 'Pour quand en avez-vous besoin ?', false],
            ['Contraintes', 'textarea', 'constraints', 'Contraintes ou informations utiles', false, 'Éléments imposés, délais d’impression, etc.'],
        ];
    }
}
