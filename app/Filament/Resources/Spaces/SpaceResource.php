<?php

namespace App\Filament\Resources\Spaces;

use App\Enums\PriceUnit;
use App\Enums\SpaceKind;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Spaces\Pages\CreateSpace;
use App\Filament\Resources\Spaces\Pages\EditSpace;
use App\Filament\Resources\Spaces\Pages\ListSpaces;
use App\Filament\Resources\Spaces\RelationManagers\ClosuresRelationManager;
use App\Filament\Resources\Spaces\RelationManagers\ImagesRelationManager;
use App\Models\Entity;
use App\Models\Space;
use App\Models\User;
use App\Support\ImageConversions;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use UnitEnum;

/** CDC 9.4: the spaces and services Sawa rents out, with their photos and closed dates. */
class SpaceResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Space::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Sawa';

    protected static ?string $modelLabel = 'espace';

    protected static ?string $navigationLabel = 'Espaces et services';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Espace')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id'))
                    ->default(fn () => Entity::query()->where('slug', 'sawa')->value('id')),
                Select::make('kind')->label('Type')->options(SpaceKind::options())->required()->default(SpaceKind::Venue->value),
                TextInput::make('name')->label('Nom')->required()->maxLength(120)->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, string $operation): void {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::limit(Str::slug((string) $state), 80, ''));
                        }
                    }),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id')))
                    ->helperText('Lettres minuscules, chiffres et tirets : /sawa/espaces/adresse.'),
                Textarea::make('summary')->label('Accroche')->rows(2)->maxLength(200)->columnSpanFull()
                    ->helperText('Une phrase sur la carte et sous le titre.'),
                Textarea::make('description')->label('Description')->rows(6)->maxLength(5000)->columnSpanFull(),
                TextInput::make('capacity')->label('Capacité (personnes)')->integer()->minValue(1),
            ]),
            Section::make('Prix et réservation')->columns(3)->schema([
                Select::make('price_unit')->label('Réservation')->options(PriceUnit::options())->required()->default(PriceUnit::Day->value)
                    ->helperText('À l’heure ou par événement : une date et des heures. À la journée ou à la nuit : des dates.'),
                TextInput::make('price')->label('Prix (FCFA)')->integer()->minValue(0)
                    ->helperText('Vide : « Tarif sur devis ».'),
                TextInput::make('deposit_percent')->label('Acompte (%)')->integer()->minValue(1)->maxValue(100)->required()->default(50)
                    ->helperText('Repris sur le devis ; son paiement confirme la réservation.'),
            ]),
            Section::make('Photo de couverture')->columns(2)->description('C’est elle qui donne envie : en grand en haut de la page et sur la carte de l’espace.')->schema([
                FileUpload::make('cover_upload')->label(fn (?Space $record): string => $record?->cover_path ? 'Remplacer la photo' : 'Photo')
                    ->image()->disk('local')->directory('space-uploads')->visibility('private')->maxSize(10240)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->dehydrated(true)
                    ->helperText('Format paysage, 2 000 px de large ou plus. Convertie automatiquement en plusieurs tailles légères.'),
                TextInput::make('cover_alt')->label('Description de la photo (obligatoire)')->maxLength(200)
                    ->required(fn (Get $get, ?Space $record): bool => filled($get('cover_upload')) || filled($record?->cover_path))
                    ->helperText('Ce que montre la photo, pour les personnes malvoyantes et les moteurs de recherche.'),
            ]),
            Section::make('Publication')->columns(2)->schema([
                Toggle::make('is_published')->label('Publié')->disabled(fn (): bool => ! self::user()->can('bookings.publish'))
                    ->helperText('Visible et réservable quand l’entité est ouverte au public.'),
                TextInput::make('sort_order')->label('Ordre')->integer()->default(0),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->reorderable('sort_order')->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('cover')->label('')->state(fn (Space $record): ?string => $record->coverUrl(480))->imageHeight(48),
                TextColumn::make('name')->label('Espace')->searchable()->weight('bold')
                    ->description(fn (Space $record): string => $record->kind->label()),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (?int $state, Space $record): string => Money::fcfa($state).' '.$record->price_unit->per())
                    ->placeholder('Sur devis'),
                TextColumn::make('images_count')->label('Photos')->counts('images'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->recordActions([
                Action::make('open')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->visible(fn (Space $record): bool => $record->is_published)
                    ->url(fn (Space $record): string => $record->publicUrl(), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [ImagesRelationManager::class, ClosuresRelationManager::class];
    }

    /**
     * Turns an uploaded cover into the WebP set; the previous set is deleted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(array $data, ?Space $record = null): array
    {
        $upload = $data['cover_upload'] ?? null;
        unset($data['cover_upload']);
        if (is_array($upload)) {
            $upload = reset($upload) ?: null;
        }
        if (is_string($upload) && $upload !== '') {
            try {
                $cover = ImageConversions::store($upload, 'spaces');
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['data.cover_upload' => $e->getMessage()]);
            }
            $record?->forgetCover();
            $data = [...$data, 'cover_path' => $cover['path'], 'cover_sizes' => $cover['sizes'], 'cover_width' => $cover['width'],
                'cover_height' => $cover['height'], 'cover_placeholder' => $cover['placeholder']];
        }
        if (! self::user()->can('bookings.publish')) {
            $data['is_published'] = $record->is_published ?? false;
        }

        return $data;
    }

    /** @return Builder<Space> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Space::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ListSpaces::route('/'), 'create' => CreateSpace::route('/create'), 'edit' => EditSpace::route('/{record}/edit')];
    }
}
