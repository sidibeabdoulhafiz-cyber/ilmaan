<?php

namespace App\Filament\Resources\Entities\Schemas;

use App\Enums\EntityStatus;
use App\Models\Entity;
use App\Support\SiteTexts;
use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

/**
 * CDC 6: every text, menu, contact, colour and image of an entity's site, as plain form fields
 * (replaces the raw JSON editor). Field names follow the setting keys: "hero.title" is setting "hero", key "title".
 */
final class EntityContentForm
{
    /** Settings stored per entity. */
    public const ENTITY_GROUPS = ['header', 'summary', 'hero', 'sections', 'services', 'packs_section', 'portfolio', 'waitlist', 'footer', 'contacts', 'socials', 'seo', 'theme', 'texts'];

    /** Settings shared by the whole group (entity_id null), edited from the portal. */
    public const GLOBAL_GROUPS = ['signature', 'labels', 'client', 'billing', 'projects'];

    /** Image settings stored as public URLs on the "site" disk. */
    public const IMAGES = ['header.logo', 'seo.share_image'];

    public static function configure(Schema $schema, Entity $entity, bool $canEditGroup): Schema
    {
        $tabs = [
            self::identity($entity),
            self::header(),
            self::home($entity),
            self::sections($entity),
            self::footer(),
            self::contacts(),
            self::seo(),
            self::theme(),
            self::texts(),
        ];
        if ($entity->is_portal && $canEditGroup) {
            $tabs[] = self::group();
        }

        return $schema->components([Tabs::make('Contenus')->tabs($tabs)->persistTabInQueryString()->columnSpanFull()]);
    }

    private static function identity(Entity $entity): Tab
    {
        return Tab::make('Identité')->schema([
            TextInput::make('header.logo_text')->label('Nom affiché dans l’en-tête')->maxLength(60)
                ->helperText('Deux mots au plus : le premier en gras, le second en dessous (ex. « ILMAAN Creative »).'),
            FileUpload::make('header.logo')->label('Logo')->disk('site')->directory($entity->slug)->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(1024)
                ->helperText('PNG, JPEG ou WebP, 1 Mo au plus, fond transparent de préférence. Vide : le monogramme « ilm ».'),
            Textarea::make('summary')->label('Présentation courte (carte sur le portail)')->rows(2)->maxLength(200)
                ->visible(! $entity->is_portal),
        ]);
    }

    private static function header(): Tab
    {
        return Tab::make('En-tête')->schema([
            Repeater::make('header.menu')->label('Menu principal')->schema(self::link())->columns(2)
                ->reorderable()->defaultItems(0)->maxItems(8)->addActionLabel('Ajouter un lien')
                ->helperText('Six liens au plus pour que le menu tienne sur une ligne.'),
            Fieldset::make('Bouton principal (en haut à droite)')->schema(self::link('header.cta', false))->columns(2),
            Fieldset::make('Bandeau d’annonce (tout en haut)')->schema([
                TextInput::make('header.badge.text')->label('Texte')->maxLength(80),
                TextInput::make('header.badge.url')->label('Lien')->maxLength(255)->rules([fn (): Closure => self::urlRule()]),
                DateTimePicker::make('header.badge.starts_at')->label('Affiché à partir du')->seconds(false),
                DateTimePicker::make('header.badge.ends_at')->label('Jusqu’au')->seconds(false)->afterOrEqual('header.badge.starts_at'),
            ])->columns(2),
        ]);
    }

    private static function home(Entity $entity): Tab
    {
        return Tab::make('Accueil')->schema([
            Section::make('Grand titre (héros)')->schema([
                Select::make('hero.background')->label('Fond')->options(['aurora' => 'Dégradé bleu', 'plain' => 'Sombre uni'])->default('aurora')->selectablePlaceholder(false),
                TextInput::make('hero.title')->label('Titre')->maxLength(140)->required(),
                TextInput::make('hero.mobile_title')->label('Titre court sur mobile')->maxLength(80)->helperText('Vide : le même titre.'),
                Textarea::make('hero.text')->label('Texte')->rows(3)->maxLength(400),
                Grid::make(2)->schema([
                    Fieldset::make('Bouton principal')->schema(self::link('hero.cta', false))->columns(1)->columnSpan(1),
                    Fieldset::make('Bouton secondaire')->schema(self::link('hero.secondary_cta', false))->columns(1)->columnSpan(1),
                ]),
            ]),
            Section::make('Liste d’attente')->visible($entity->status === EntityStatus::ComingSoon)->schema([
                TextInput::make('waitlist.title')->label('Titre')->maxLength(120),
                Textarea::make('waitlist.text')->label('Texte')->rows(2)->maxLength(300),
                TextInput::make('waitlist.cta')->label('Bouton')->maxLength(60),
                TextInput::make('waitlist.success')->label('Message après inscription')->maxLength(200),
            ]),
        ]);
    }

    private static function sections(Entity $entity): Tab
    {
        return Tab::make('Sections')->schema([
            Section::make('Nos entités')->visible($entity->is_portal)->schema([
                TextInput::make('sections.entities_title')->label('Titre')->maxLength(120),
                TextInput::make('sections.entities_accent')->label('Suite du titre (en couleur)')->maxLength(120),
                Textarea::make('sections.entities_lead')->label('Introduction')->rows(2)->maxLength(300),
            ])->collapsible(),
            Section::make('Services')->visible(! $entity->is_portal)->schema([
                Grid::make(3)->schema([
                    TextInput::make('services.label')->label('Petit titre')->maxLength(40),
                    TextInput::make('services.title')->label('Titre')->maxLength(120),
                    TextInput::make('services.title_accent')->label('Suite du titre (en couleur)')->maxLength(120),
                ]),
                Repeater::make('services.items')->label('Services')->schema([
                    TextInput::make('title')->label('Service')->required()->maxLength(80),
                    Textarea::make('text')->label('Description')->rows(2)->maxLength(300),
                ])->columns(2)->reorderable()->defaultItems(0)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)->addActionLabel('Ajouter un service'),
            ])->collapsible(),
            Section::make('Packs')->visible(! $entity->is_portal)->schema([
                Grid::make(3)->schema([
                    TextInput::make('packs_section.label')->label('Petit titre')->maxLength(40),
                    TextInput::make('packs_section.title')->label('Titre')->maxLength(120),
                    TextInput::make('packs_section.title_accent')->label('Suite du titre (en couleur)')->maxLength(120),
                ]),
                Textarea::make('packs_section.lead')->label('Introduction')->rows(2)->maxLength(300),
                Grid::make(3)->schema([
                    TextInput::make('packs_section.price_on_quote')->label('Prix non renseigné')->maxLength(40)->placeholder('Tarif sur devis'),
                    TextInput::make('packs_section.featured')->label('Étiquette du pack mis en avant')->maxLength(30)->placeholder('Recommandé'),
                    TextInput::make('packs_section.cta')->label('Bouton de la fiche pack')->maxLength(40)->placeholder('Choisir ce pack'),
                    TextInput::make('packs_section.details')->label('Lien vers la fiche')->maxLength(40)->placeholder('Voir le détail'),
                    TextInput::make('packs_section.delivery')->label('Libellé « délai »')->maxLength(40)->placeholder('Délai'),
                    TextInput::make('packs_section.volume')->label('Libellé « volume »')->maxLength(40)->placeholder('Volume'),
                    TextInput::make('packs_section.revisions')->label('Libellé « révisions »')->maxLength(40)->placeholder('Révisions incluses'),
                    TextInput::make('packs_section.logos')->label('Libellé « logo »')->maxLength(40)->placeholder('Logo'),
                    TextInput::make('packs_section.logos_unit')->label('Unité des propositions')->maxLength(40)->placeholder('propositions'),
                    TextInput::make('packs_section.other')->label('Groupe des packs sans catégorie')->maxLength(40)->placeholder('Autres packs'),
                ]),
            ])->collapsible(),
            Section::make('Portfolio')->visible(! $entity->is_portal)->schema([
                Grid::make(3)->schema([
                    TextInput::make('portfolio.label')->label('Petit titre')->maxLength(40),
                    TextInput::make('portfolio.title')->label('Titre')->maxLength(120),
                    Select::make('portfolio.cover_ratio')->label('Format des vignettes')->options(['4/3' => '4/3 (paysage)', '1/1' => '1/1 (carré)', '3/4' => '3/4 (portrait)', '16/9' => '16/9 (large)'])->default('4/3'),
                ]),
                Textarea::make('portfolio.lead')->label('Introduction')->rows(2)->maxLength(300),
                TagsInput::make('portfolio.categories')->label('Types de réalisation proposés')->placeholder('Ajouter un type'),
                Textarea::make('portfolio.empty')->label('Message quand aucune réalisation n’est publiée')->rows(2)->maxLength(300),
            ])->collapsible(),
            Section::make('Bloc « IA »')->schema([
                TextInput::make('sections.ai.title')->label('Titre')->maxLength(120),
                Textarea::make('sections.ai.text')->label('Texte')->rows(3)->maxLength(500),
            ])->collapsible()->collapsed(),
        ]);
    }

    private static function footer(): Tab
    {
        return Tab::make('Pied de page')->schema([
            Textarea::make('footer.about')->label('Texte de présentation')->rows(3)->maxLength(400),
            Repeater::make('footer.columns')->label('Colonnes de liens')->schema([
                TextInput::make('title')->label('Titre de la colonne')->required()->maxLength(40),
                Repeater::make('links')->label('Liens')->schema(self::link())->columns(2)->reorderable()->defaultItems(1)->addActionLabel('Ajouter un lien'),
            ])->reorderable()->defaultItems(0)->maxItems(3)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel('Ajouter une colonne')
                ->helperText('Les liens vers les pages légales et les autres entités sont ajoutés automatiquement.'),
        ]);
    }

    private static function contacts(): Tab
    {
        return Tab::make('Contacts et réseaux')->schema([
            Grid::make(2)->schema([
                TextInput::make('contacts.email')->label('Email')->email()->maxLength(190),
                TextInput::make('contacts.whatsapp')->label('Numéro WhatsApp')->tel()->maxLength(30)->placeholder('+225 07 00 00 00 00'),
                TagsInput::make('contacts.phones')->label('Téléphones')->placeholder('Ajouter un numéro')->columnSpanFull(),
            ]),
            Fieldset::make('Adresse (référencement local)')->schema([
                TextInput::make('contacts.address.street')->label('Rue, quartier')->maxLength(190),
                TextInput::make('contacts.address.city')->label('Ville')->maxLength(80)->placeholder('Abidjan'),
                TextInput::make('contacts.address.country')->label('Code pays')->maxLength(2)->placeholder('CI'),
                // Opening hours, picked in plain words; Google reads them (local SEO, CDC 5).
                Select::make('contacts.hours.days')->label('Jours d’ouverture')->placeholder('Non renseigné')
                    ->options(['Mo-Fr' => 'Du lundi au vendredi', 'Mo-Sa' => 'Du lundi au samedi', 'Mo-Su' => 'Tous les jours']),
                Select::make('contacts.hours.opens')->label('Ouverture')->options(self::hours())->placeholder('—'),
                Select::make('contacts.hours.closes')->label('Fermeture')->options(self::hours())->placeholder('—'),
                TextInput::make('contacts.map_url')->label('Lien vers la carte')->url()->maxLength(500)->columnSpanFull(),
            ])->columns(2),
            Repeater::make('socials')->label('Réseaux sociaux')->schema([
                TextInput::make('label')->label('Nom affiché')->required()->maxLength(30)->placeholder('Facebook'),
                TextInput::make('url')->label('Adresse de la page')->required()->url()->startsWith(['https://'])->maxLength(255),
            ])->columns(2)->reorderable()->defaultItems(0)->addActionLabel('Ajouter un réseau'),
        ]);
    }

    private static function seo(): Tab
    {
        return Tab::make('Référencement')->schema([
            TextInput::make('seo.title')->label('Titre de la page d’accueil')->maxLength(70)->helperText('70 caractères au plus.'),
            Textarea::make('seo.description')->label('Description de la page d’accueil')->rows(2)->maxLength(160)->helperText('160 caractères au plus. Vide : la signature du groupe.'),
            FileUpload::make('seo.share_image')->label('Image de partage (réseaux sociaux, WhatsApp)')->disk('site')->directory('partage')->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(2048)
                ->helperText('1200 × 630 px conseillé, 2 Mo au plus.'),
        ]);
    }

    private static function theme(): Tab
    {
        $color = fn (string $key, string $label, string $help) => ColorPicker::make('theme.'.$key)->label($label)->helperText($help)
            ->regex('/^#[0-9a-fA-F]{6}$/');

        return Tab::make('Couleurs')->schema([
            Grid::make(2)->schema([
                $color('primary', 'Couleur principale', 'Boutons et liens forts.'),
                $color('primary-contrast', 'Texte sur la couleur principale', 'Souvent blanc.'),
                $color('accent', 'Couleur d’accent', 'Petites touches (puces, étiquettes).'),
                $color('accent-contrast', 'Texte sur l’accent', 'Souvent très foncé.'),
                $color('accent-text', 'Accent pour du texte', 'Version plus foncée de l’accent, lisible sur fond clair.'),
                $color('surface-alt', 'Fond des sections alternées', 'Très clair.'),
            ]),
        ]);
    }

    private static function texts(): Tab
    {
        $sections = [];
        foreach (SiteTexts::SECTIONS as $section => $definition) {
            $fields = [];
            foreach ($definition['texts'] as $key => [$label, $default]) {
                $field = mb_strlen($default) > 70
                    ? Textarea::make('texts.'.$section.'.'.$key)->rows(2)
                    : TextInput::make('texts.'.$section.'.'.$key);
                $fields[] = $field->label($label)->placeholder($default)->maxLength(300);
            }
            $sections[] = Section::make($definition['label'])->schema($fields)->columns(2)->collapsible()->collapsed();
        }

        return Tab::make('Textes')->schema([
            ...$sections,
        ]);
    }

    private static function group(): Tab
    {
        return Tab::make('Commun au groupe')->schema([
            Textarea::make('global.signature')->label('Signature du groupe')->rows(2)->maxLength(200),
            Section::make('Libellés communs')->columns(2)->collapsible()->schema([
                TextInput::make('global.labels.account')->label('Lien vers l’espace client')->maxLength(40),
                TextInput::make('global.labels.group_switcher')->label('Menu des entités')->maxLength(40),
                TextInput::make('global.labels.our_entities')->label('Titre « Nos entités »')->maxLength(40),
                TextInput::make('global.labels.group_member')->label('Mention « entité du groupe »')->maxLength(80),
                TextInput::make('global.labels.contact')->label('Titre « Contact »')->maxLength(40),
                TextInput::make('global.labels.coming_soon')->label('Étiquette « Bientôt »')->maxLength(30),
                TextInput::make('global.labels.home')->label('Lien « Accueil »')->maxLength(30),
            ]),
            Section::make('Espace client')->collapsible()->schema([
                TextInput::make('global.client.next_action_title')->label('Titre « prochaine action »')->maxLength(60),
                Textarea::make('global.client.empty_text')->label('Message sans action en attente')->rows(2)->maxLength(300),
                Repeater::make('global.client.nav')->label('Menu de l’espace client')->schema(self::link())->columns(2)->reorderable()->defaultItems(0)->maxItems(5),
            ]),
            Section::make('Facturation et projets')->columns(3)->collapsible()->schema([
                TextInput::make('global.billing.deposit_percent')->label('Acompte (%)')->integer()->minValue(0)->maxValue(100),
                TextInput::make('global.billing.quote_validity_days')->label('Validité d’un devis (jours)')->integer()->minValue(1)->maxValue(365),
                TextInput::make('global.projects.reminder_days')->label('Relance du client après (jours)')->integer()->minValue(1)->maxValue(60),
                TextInput::make('global.projects.preview_retention_days')->label('Conservation des aperçus après livraison (jours)')->integer()->minValue(1)->maxValue(365),
                TextInput::make('global.projects.delivery_retention_days')->label('Fichiers livrés gardés sur le serveur (jours)')->integer()->minValue(1)->maxValue(730)
                    ->helperText('Vide : jamais supprimés. Les liens externes ne sont pas concernés.'),
                TextInput::make('global.projects.delivery_reminder_days')->label('Rappel au client avant suppression (jours)')->integer()->minValue(0)->maxValue(60),
                TextInput::make('global.projects.link_validity_days')->label('Validité du lien de validation (jours)')->integer()->minValue(1)->maxValue(90),
            ]),
        ]);
    }

    /** @return array<string, string> "08:00" => "8 h 00", every half hour from 6 h to 22 h. */
    private static function hours(): array
    {
        $hours = [];
        for ($minutes = 6 * 60; $minutes <= 22 * 60; $minutes += 30) {
            $hours[sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60)] = sprintf('%d h %02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $hours;
    }

    /**
     * A label + address pair; inside a repeater (no prefix) or for a fixed button.
     *
     * @return array<int, TextInput>
     */
    private static function link(?string $prefix = null, bool $required = true): array
    {
        $name = fn (string $field): string => $prefix === null ? $field : $prefix.'.'.$field;

        return [
            TextInput::make($name('label'))->label('Texte')->maxLength(60)->required($required),
            TextInput::make($name('url'))->label('Lien')->maxLength(255)->required($required)->placeholder('/creative#packs')
                ->rules([fn (): Closure => self::urlRule()]),
        ];
    }

    /** Site path, anchor, https, mailto or tel only (never javascript: or data:). */
    public static function urlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (! is_string($value) || ! preg_match('~^(/(?!/)|#|https://|mailto:|tel:\+?[0-9 ]+$)~i', $value)) {
                $fail('Lien attendu : un chemin du site (/creative), une ancre (#packs), une adresse https://, mailto: ou tel:.');
            }
        };
    }
}
