<?php

namespace App\Filament\Resources\Entities\Schemas;

use App\Contracts\SmsSender;
use App\Enums\EntityStatus;
use App\Enums\LogoType;
use App\Enums\MobileMoneyOperator;
use App\Models\Entity;
use App\Support\MenuAudience;
use App\Support\Phone;
use App\Support\SiteTexts;
use App\Support\SmsSettings;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * CDC 6: every text, menu, contact, colour and image of an entity's site, as plain form fields
 * (replaces the raw JSON editor). Field names follow the setting keys: "hero.title" is setting "hero", key "title".
 */
final class EntityContentForm
{
    /** Settings stored per entity. */
    public const ENTITY_GROUPS = ['header', 'summary', 'hero', 'sections', 'services', 'packs_section', 'portfolio', 'faq', 'waitlist', 'logo_band', 'footer', 'socials', 'seo', 'theme', 'texts', 'maintenance'];

    /** Settings shared by the whole group (entity_id null), edited from the portal. */
    public const GLOBAL_GROUPS = ['signature', 'labels', 'client', 'billing', 'projects', 'security', 'referral', 'loyalty', 'emailing', 'sms', 'manual_payment'];

    /** Uploaded files (images, the hero video) stored as public URLs on the "site" disk. */
    public const IMAGES = ['header.logo', 'header.logo_dark', 'header.favicon', 'seo.share_image', 'hero.image', 'hero.mobile_image', 'hero.video'];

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
            self::maintenance(),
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
            FileUpload::make('header.logo_dark')->label('Logo pour fond sombre')->disk('site')->directory($entity->slug)->visibility('public')
                ->image()->acceptedFileTypes(['image/png', 'image/webp'])->maxSize(1024)
                ->helperText('Version claire du logo, affichée dans le pied de page sombre. PNG ou WebP transparent. Vide : le nom en texte.'),
            FileUpload::make('header.favicon')->label('Icône de l’onglet (favicon)')->disk('site')->directory($entity->slug)->visibility('public')
                ->image()->acceptedFileTypes(['image/png'])->maxSize(512)->imageResizeMode('cover')->imageResizeTargetWidth('512')->imageResizeTargetHeight('512')
                ->helperText('PNG carré, 512 × 512 px conseillé. Vide : l’icône du groupe.'),
            Textarea::make('summary')->label('Présentation courte (carte sur le portail)')->rows(2)->maxLength(200)
                ->visible(! $entity->is_portal),
        ]);
    }

    private static function header(): Tab
    {
        return Tab::make('En-tête')->schema([
            Repeater::make('header.menu')->label('Menu principal')->schema([...self::link(), self::audience(MenuAudience::PUBLIC_OPTIONS)])->columns(3)
                ->reorderable()->defaultItems(0)->maxItems(8)->addActionLabel('Ajouter un lien')
                ->helperText('Six liens au plus pour que le menu tienne sur une ligne.'),
            Fieldset::make('Bouton principal (en haut à droite)')->schema(self::link('header.cta', false))->columns(2),
            Text::make('La barre d’annonce tout en haut, les popups et les bannières se règlent dans Contenus › Annonces.'),
        ]);
    }

    private static function home(Entity $entity): Tab
    {
        $photo = fn (string $key, string $label, string $help) => FileUpload::make($key)->label($label)
            ->required(fn (Get $get): bool => $key === 'hero.image' && filled($get('hero.video')))->disk('site')->directory($entity->slug)->visibility('public')
            ->image()->acceptedFileTypes(['image/jpeg', 'image/webp'])->maxSize(2048)->imageResizeMode('contain')->imageResizeUpscale(false)
            ->imageResizeTargetWidth('2400')->imageResizeTargetHeight('2400')->helperText($help);

        return Tab::make('Accueil')->schema([
            Section::make('Grand titre (héros)')->schema([
                Select::make('hero.background')->label('Fond sans photo')->options(['aurora' => 'Dégradé bleu', 'plain' => 'Sombre uni'])->default('aurora')->selectablePlaceholder(false),
                Grid::make(2)->schema([
                    $photo('hero.image', 'Photo de fond (ordinateur)', 'Paysage, 2 000 px de large conseillé, JPEG ou WebP, 2 Mo au plus. Un voile sombre garde le titre lisible.'),
                    $photo('hero.mobile_image', 'Photo de fond (téléphone)', 'Portrait, 1 200 px de haut conseillé. Vide : la photo ordinateur, recadrée.'),
                ]),
                FileUpload::make('hero.video')->label('Vidéo légère de fond (facultative, ordinateur)')->disk('site')->directory($entity->slug)->visibility('public')
                    ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(4096)
                    ->helperText('MP4 ou WebM, sans son, 10 à 20 secondes en boucle, 4 Mo au plus. Elle remplace la photo sur ordinateur une fois chargée ; les téléphones, les connexions en mode économie et les visiteurs qui limitent les animations gardent la photo, obligatoire.'),
                TextInput::make('hero.image_alt')->label('Description de la photo')->maxLength(200)
                    ->required(fn (Get $get): bool => filled($get('hero.image')) || filled($get('hero.mobile_image')) || filled($get('hero.video')))
                    ->helperText('Ce que montre la photo, pour les personnes malvoyantes et les moteurs de recherche. Elle apparaît aussi sur la carte de l’entité, sur le portail.'),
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
            // CDC 6.5: the scrolling band of client and partner logos (the logos themselves: Contenus › Clients et partenaires).
            Section::make('Clients et partenaires')->visible(! $entity->is_portal)->schema([
                Toggle::make('logo_band.enabled')->label('Afficher le bandeau de logos'),
                Select::make('logo_band.position')->label('Emplacement sur l’accueil')->selectablePlaceholder(false)->default('before_contact')
                    ->options(['after_hero' => 'Juste sous la bannière', 'before_contact' => 'Avant le contact']),
                Toggle::make('logo_band.split_by_type')->label('Un bandeau par type (clients, partenaires, institutionnels)'),
                Toggle::make('logo_band.grayscale')->label('Logos en gris, en couleur au survol'),
                Grid::make(3)->schema([
                    TextInput::make('logo_band.titles.client')->label('Titre des clients')->maxLength(80)->placeholder(LogoType::Client->defaultTitle()),
                    TextInput::make('logo_band.titles.partner')->label('Titre des partenaires')->maxLength(80)->placeholder(LogoType::Partner->defaultTitle()),
                    TextInput::make('logo_band.titles.institutional')->label('Titre des institutionnels')->maxLength(80)->placeholder(LogoType::Institutional->defaultTitle()),
                ]),
            ])->columns(2)->collapsible(),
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
            // CDC 5, 7: questions shown before the contact, read by search engines (FAQPage), with a search box.
            Section::make('Questions fréquentes')->schema([
                Grid::make(2)->schema([
                    TextInput::make('faq.title')->label('Titre')->maxLength(120)->placeholder('Questions fréquentes'),
                    TextInput::make('faq.search_placeholder')->label('Texte du champ de recherche')->maxLength(80)->placeholder('Posez votre question'),
                ]),
                Textarea::make('faq.lead')->label('Introduction')->rows(2)->maxLength(300),
                Repeater::make('faq.items')->label('Questions')->schema([
                    TextInput::make('question')->label('Question')->required()->maxLength(160),
                    Textarea::make('answer')->label('Réponse')->required()->rows(3)->maxLength(1000),
                ])->reorderable()->defaultItems(0)->collapsible()->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->addActionLabel('Ajouter une question')->maxItems(40),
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
                Repeater::make('links')->label('Liens')->schema([...self::link(), self::audience(MenuAudience::PUBLIC_OPTIONS)])->columns(3)->reorderable()->defaultItems(1)->addActionLabel('Ajouter un lien'),
            ])->reorderable()->defaultItems(0)->maxItems(3)->collapsible()->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel('Ajouter une colonne')
                ->helperText('Les liens vers les pages légales et les autres entités sont ajoutés automatiquement.'),
        ]);
    }

    private static function contacts(): Tab
    {
        return Tab::make('Réseaux sociaux')->schema([
            Text::make('Email, téléphones, WhatsApp, adresse et horaires se modifient dans Contenus › Contacts.'),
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
            Grid::make(2)->schema([
                Select::make('theme.radius')->label('Coins des cartes et des images')->placeholder('Arrondis (par défaut)')
                    ->options(['0.125rem' => 'Presque droits', '0.5rem' => 'Arrondis', '1rem' => 'Très arrondis']),
                Select::make('theme.btn-radius')->label('Style des boutons')->placeholder('Comme les cartes (par défaut)')
                    ->options(['0px' => 'Carrés', '0.5rem' => 'Arrondis', '999px' => 'Pilule']),
                Select::make('theme.dark_mode')->label('Mode sombre')->placeholder('Désactivé (par défaut)')
                    ->options(['auto' => 'Suivre le réglage du téléphone ou de l’ordinateur du visiteur'])
                    ->helperText('Fonds foncés et textes clairs quand l’appareil du visiteur est en mode sombre. Vos couleurs principale et d’accent restent. Pensez au logo pour fond sombre.'),
            ]),
        ]);
    }

    /** CDC 6: maintenance mode with a custom message, and pages closed one by one (D057). */
    private static function maintenance(): Tab
    {
        return Tab::make('Maintenance')->schema([
            Toggle::make('maintenance.enabled')->label('Site en maintenance')->live()
                ->helperText('Les visiteurs voient seulement le message ci-dessous. L’équipe connectée à l’admin voit le site normalement. L’espace client reste ouvert.'),
            TextInput::make('maintenance.title')->label('Titre')->maxLength(80)->placeholder('Nous revenons très vite.'),
            Textarea::make('maintenance.message')->label('Message aux visiteurs')->rows(3)->maxLength(400)
                ->placeholder('Nous améliorons notre site. Revenez dans quelques heures, ou écrivez-nous.'),
            TagsInput::make('maintenance.pages')->label('Pages fermées (le reste du site reste ouvert)')->placeholder('/creative/brief')
                ->nestedRecursiveRules(['regex:/^\/[a-z0-9\/*_-]*$/', 'max:200'])
                ->helperText('Une * remplace la fin d’une adresse : /creative/packs/* ferme toutes les pages de packs.'),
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
                Repeater::make('global.client.nav')->label('Menu de l’espace client (barre du bas sur téléphone)')->schema([
                    ...self::link(),
                    Select::make('icon')->label('Icône')->options(MenuAudience::ICONS)->placeholder('Automatique'),
                    self::audience(MenuAudience::CLIENT_OPTIONS),
                ])->columns(4)->reorderable()->defaultItems(0)->maxItems(5),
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
            Section::make('Code de confirmation par email')->columns(3)->collapsible()
                ->description('Code à 6 chiffres envoyé à chaque nouveau client pour confirmer son adresse.')->schema([
                    TextInput::make('global.security.code_validity_minutes')->label('Valable pendant (minutes)')->integer()->minValue(1)->maxValue(60)->required(),
                    TextInput::make('global.security.code_max_attempts')->label('Essais permis')->integer()->minValue(1)->maxValue(10)->required(),
                    TextInput::make('global.security.code_sends_per_hour')->label('Envois par heure au plus')->integer()->minValue(1)->maxValue(20)->required(),
                ]),
            Section::make('Emailing')->columns(3)->collapsible()
                ->description('Règles d’envoi des campagnes. Les emails liés aux commandes passent toujours en premier.')->schema([
                    TextInput::make('global.emailing.daily_limit')->label('Emails par jour au plus (quota du plan)')->integer()->minValue(1)->maxValue(100000)->required(),
                    TextInput::make('global.emailing.transactional_reserve')->label('Part gardée pour les emails de commande')->integer()->minValue(0)->maxValue(100000)->required(),
                    TextInput::make('global.emailing.weekly_cap')->label('Campagnes par contact et par semaine au plus')->integer()->minValue(1)->maxValue(20)->required(),
                    TextInput::make('global.emailing.quiet_start')->label('Heures calmes : de (heure)')->integer()->minValue(0)->maxValue(23)->required(),
                    TextInput::make('global.emailing.quiet_end')->label('jusqu’à (heure)')->integer()->minValue(0)->maxValue(23)->required(),
                ]),
            Section::make('Paiement par transfert (solution de secours)')->collapsible()
                ->description('Le client envoie l’argent par Mobile Money puis la capture du reçu ; vous vérifiez dans Facturation → Transferts à vérifier.')->schema([
                    Toggle::make('global.manual_payment.enabled')->label('Proposer le paiement par transfert'),
                    Repeater::make('global.manual_payment.accounts')->label('Numéros où recevoir les transferts')->addActionLabel('Ajouter un numéro')
                        ->columns(3)->maxItems(4)->defaultItems(0)->schema([
                            Select::make('operator')->label('Service')->options(MobileMoneyOperator::options())->required(),
                            TextInput::make('number')->label('Numéro')->required()->maxLength(20),
                            TextInput::make('holder')->label('Au nom de')->maxLength(80),
                        ]),
                    Textarea::make('global.manual_payment.instructions')->label('Consignes (facultatif)')->rows(2)->maxLength(500),
                ]),
            Section::make('SMS (option)')->key('sms-option')->columns(2)->collapsible()
                ->description('Canal secondaire, éteint par défaut. Les clients qui l’acceptent reçoivent aussi par SMS les nouvelles de leurs projets.')->schema([
                    Toggle::make('global.sms.enabled')->label('Envoyer des SMS')->columnSpanFull(),
                    TextInput::make('global.sms.sender_name')->label('Nom de l’expéditeur')->maxLength(11)->regex('/^[A-Za-z0-9]+$/')
                        ->placeholder('ILMAAN')->helperText('11 lettres ou chiffres au plus, sans espace ; à faire accepter par chaque opérateur.'),
                ])->footerActions([
                    Action::make('smsTest')->label('Envoyer un SMS d’essai')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                        ->schema([TextInput::make('phone')->label('Numéro')->tel()->required()->placeholder('+225 07 00 00 00 00')])
                        ->action(function (array $data): void {
                            $phone = Phone::normalize((string) $data['phone']);
                            if ($phone === null || preg_match(Phone::PATTERN, $phone) !== 1) {
                                Notification::make()->title('Numéro invalide : +225 suivi de 10 chiffres.')->danger()->send();

                                return;
                            }
                            if (! SmsSettings::enabled()) {
                                Notification::make()->title('Activez d’abord l’envoi de SMS et enregistrez.')->warning()->send();

                                return;
                            }
                            app(SmsSender::class)->send($phone, 'Essai : les SMS d’ILMAAN fonctionnent.', SmsSettings::senderName());
                            Notification::make()->title('SMS d’essai envoyé au '.$phone)->success()->send();
                        }),
                ]),
            Section::make('Fidélité')->columns(3)->collapsible()
                ->description('Chaque avantage s’active séparément.')->schema([
                    Toggle::make('global.loyalty.cashback_enabled')->label('Crédit après chaque paiement')->columnSpanFull(),
                    TextInput::make('global.loyalty.cashback_percent')->label('Part du paiement en ligne rendue en crédit')->integer()->minValue(1)->maxValue(100)->suffix('%'),
                    TextInput::make('global.loyalty.cashback_validity_days')->label('Crédit valable (jours)')->integer()->minValue(1)->maxValue(3650)->placeholder('Sans limite'),
                    Toggle::make('global.loyalty.birthday_enabled')->label('Offre d’anniversaire (code personnel envoyé par email)')->columnSpanFull(),
                    TextInput::make('global.loyalty.birthday_percent')->label('Remise d’anniversaire')->integer()->minValue(1)->maxValue(100)->suffix('%'),
                    TextInput::make('global.loyalty.birthday_validity_days')->label('Code valable (jours)')->integer()->minValue(1)->maxValue(365),
                ]),
            Section::make('Parrainage')->columns(2)->collapsible()
                ->description('Les récompenses elles-mêmes se règlent dans Parrainage → Règles de récompense.')->schema([
                    Toggle::make('global.referral.enabled')->label('Programme de parrainage ouvert')->columnSpanFull(),
                    TextInput::make('global.referral.safety_days')->label('Délai de sécurité après le paiement du filleul (jours)')->integer()->minValue(0)->maxValue(90)->required(),
                    TextInput::make('global.referral.daily_cap')->label('Récompenses par personne et par jour')->integer()->minValue(1)->maxValue(100)
                        ->placeholder('Sans plafond')->helperText('Au-delà, les suivantes attendent votre validation.'),
                    TextInput::make('global.referral.review_above')->label('Valider à la main au-dessus de')->integer()->minValue(1)->suffix('FCFA')
                        ->placeholder('Jamais'),
                ]),
        ]);
    }

    /**
     * Who sees a menu link (D059).
     *
     * @param  array<string, string>  $options
     */
    private static function audience(array $options): Select
    {
        return Select::make('audience')->label('Visible par')->options($options)->default('all')->selectablePlaceholder(false)
            ->in(array_keys($options));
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
