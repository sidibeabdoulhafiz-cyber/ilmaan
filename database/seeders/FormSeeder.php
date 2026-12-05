<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Enums\RequestType;
use App\Models\Entity;
use App\Models\Form;
use Illuminate\Database\Seeder;

/** Starter forms (CDC 8.1), fully editable in the admin. */
class FormSeeder extends Seeder
{
    private const SERVICES = [
        'Direction artistique', 'Identité visuelle et branding', 'Design graphique', 'Communication digitale',
        'Communication événementielle', 'Production de contenus', 'Motion design et vidéo', 'UI/UX et web design',
    ];

    public function run(): void
    {
        $creative = Entity::query()->where('slug', 'creative')->first();
        if ($creative !== null) {
            $this->form($creative, 'devis', RequestType::CreativeQuote, [
                'name' => 'Demander un devis',
                'intro' => 'Décrivez votre besoin en quelques mots : nous revenons vers vous avec une proposition.',
                'submit_label' => 'Envoyer ma demande',
                // Contact email given by the owner (docs/CONTENT_SOURCES.md).
                'recipients' => ['contact.ilmaancreative@gmail.com'],
                'confirmation_message' => 'Merci ! Votre demande est bien reçue. Nous vous répondons rapidement.',
            ], [
                ['text', 'name', 'Votre nom', true],
                ['email', 'email', 'Votre email', true],
                ['phone', 'phone', 'Votre téléphone', false, 'Format +225, utile pour vous joindre sur WhatsApp.'],
                // Services only: packs have their own pages and order path (owner, 05/12/2026).
                ['select', 'service', 'Prestation souhaitée', true, null, self::SERVICES],
                ['budget', 'budget', 'Budget envisagé (FCFA)', false],
                ['date', 'deadline', 'Date souhaitée', false],
                ['textarea', 'message', 'Votre projet', true],
                ['file', 'attachment', 'Pièce jointe (facultatif)', false, 'Image ou PDF, 10 Mo maximum.'],
            ]);
        }

        $portal = Entity::query()->where('is_portal', true)->first();
        if ($portal !== null) {
            $this->form($portal, 'contact', RequestType::Contact, [
                'name' => 'Nous contacter',
                'submit_label' => 'Envoyer',
                'recipients' => [], // TODO(owner): group contact address (Q19) — administrators until then.
                'confirmation_message' => 'Merci, votre message est bien reçu.',
            ], [
                ['text', 'name', 'Votre nom', true],
                ['email', 'email', 'Votre email', true],
                ['phone', 'phone', 'Votre téléphone', false],
                ['select', 'topic', 'Sujet', true, null, ['Creative', 'Academy', 'Sawa', 'Soft', 'Partenariat', 'Autre']],
                ['textarea', 'message', 'Votre message', true],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{0: string, 1: string, 2: string, 3: bool, 4?: string|null, 5?: array<int, string>}>  $fields
     */
    private function form(Entity $entity, string $slug, RequestType $type, array $attributes, array $fields): void
    {
        $form = Form::query()->firstOrCreate(
            ['entity_id' => $entity->id, 'slug' => $slug],
            [...$attributes, 'request_type' => $type, 'is_active' => true],
        );
        if (! $form->wasRecentlyCreated) {
            return; // Never overwrite edits made in the admin.
        }

        foreach ($fields as $i => $f) {
            $form->fields()->create([
                'type' => FieldType::from($f[0]), 'name' => $f[1], 'label' => $f[2], 'is_required' => $f[3],
                'help' => $f[4] ?? null, 'options' => $f[5] ?? null, 'sort_order' => $i,
            ]);
        }
    }
}
