<?php

namespace App\Filament\Resources\Announcements;

use App\Enums\AnnouncementKind;
use App\Enums\AnnouncementTemplate;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Filament\Resources\Entities\Schemas\EntityContentForm;
use App\Models\Announcement;
use App\Models\Coupon;
use App\Models\Entity;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 6: announcements and special banners, scheduled and targeted, previewed on mobile and desktop. */
class AnnouncementResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'annonce';

    protected static ?string $pluralModelLabel = 'annonces';

    protected static ?string $navigationLabel = 'Annonces';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $allEntities = self::user()->accessibleEntityIds() === null;

        return $schema->components([
            Select::make('template')->label('Partir d’un modèle (facultatif)')->options(AnnouncementTemplate::options())->live()
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    foreach (AnnouncementTemplate::tryFrom((string) $state)?->defaults() ?? [] as $field => $value) {
                        $set($field, $value);
                    }
                })
                ->helperText('Remplit le formulaire ; tout reste modifiable.'),
            Fieldset::make('Contenu')->columns(2)->schema([
                Select::make('kind')->label('Emplacement')->options(AnnouncementKind::options())->required()->default(AnnouncementKind::TopBar->value)->live(),
                Select::make('entity_id')->label('Site')->required(! $allEntities)->placeholder($allEntities ? 'Tous les sites' : null)
                    ->options(fn (): array => Entity::query()->accessibleBy(self::user())->orderBy('sort_order')->pluck('name', 'id')->all()),
                TextInput::make('title')->label('Titre')->required()->maxLength(120)->columnSpanFull(),
                Textarea::make('text')->label('Texte')->rows(2)->maxLength(300)->columnSpanFull(),
                FileUpload::make('image_path')->label('Image (popup et bannière)')->image()->disk('site')->directory('announcements')->visibility('public')
                    ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(1024)->columnSpanFull()
                    ->visible(fn (Get $get): bool => in_array($get('kind'), [AnnouncementKind::Popup->value, AnnouncementKind::HeroBanner->value], true)),
                TextInput::make('button_label')->label('Texte du bouton')->maxLength(40),
                TextInput::make('button_url')->label('Lien du bouton')->maxLength(2048)->placeholder('/creative/brief')
                    ->rules([fn (): Closure => EntityContentForm::urlRule()]),
                Select::make('coupon_id')->label('Code promo lié (facultatif)')->searchable()
                    ->options(fn (): array => Coupon::query()->where('is_active', true)->orderBy('code')->pluck('code', 'id')->all())
                    ->helperText('Ajouté au lien du bouton (?promo=CODE) et appliqué au devis du client.'),
                Select::make('tone')->label('Couleurs')->options(Announcement::TONES)->required()->default('primary')->selectablePlaceholder(false),
                Toggle::make('countdown')->label('Compte à rebours jusqu’à la fin')->live()
                    ->helperText('Demande une date de fin.'),
            ]),
            Fieldset::make('Planification')->columns(2)->schema([
                DateTimePicker::make('starts_at')->label('Début')->seconds(false),
                DateTimePicker::make('ends_at')->label('Fin')->seconds(false)->after('starts_at')
                    ->required(fn (Get $get): bool => (bool) $get('countdown')),
                Select::make('frequency')->label('Fréquence')->options(Announcement::FREQUENCIES)->required()->default('always')->selectablePlaceholder(false),
                TextInput::make('priority')->label('Priorité')->integer()->default(0)
                    ->helperText('Une seule annonce par emplacement : la plus prioritaire.'),
            ]),
            Fieldset::make('Ciblage')->columns(2)->schema([
                Select::make('audience')->label('Pour qui')->options(Announcement::AUDIENCES)->required()->default('all')->selectablePlaceholder(false),
                Select::make('device')->label('Écran')->options(Announcement::DEVICES)->required()->default('all')->selectablePlaceholder(false),
                TagsInput::make('pages')->label('Pages (facultatif)')->placeholder('/creative/portfolio*')->columnSpanFull()
                    ->nestedRecursiveRules(['regex:/^\/[a-z0-9\/*_-]*$/', 'max:200'])
                    ->helperText('Vide : toutes les pages du site. Une * remplace la fin d’une adresse.'),
            ]),
            Toggle::make('is_published')->label('Publiée')
                ->visible(fn (?Announcement $record): bool => $record === null ? self::user()->can('settings.publish') : self::user()->can('publish', $record)),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Titre')->searchable()->limit(50),
                TextColumn::make('kind')->label('Emplacement')->formatStateUsing(fn (AnnouncementKind $state): string => $state->label()),
                TextColumn::make('entity.name')->label('Site')->placeholder('Tous'),
                TextColumn::make('ends_at')->label('Fin')->dateTime('d/m/Y H:i')->placeholder('—'),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
            ])
            ->recordActions([
                Action::make('preview')->label('Aperçu')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Announcement $record): string => route('admin.announcements.preview', $record), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /** @return Builder<Announcement> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Announcement::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnnouncements::route('/')];
    }
}
