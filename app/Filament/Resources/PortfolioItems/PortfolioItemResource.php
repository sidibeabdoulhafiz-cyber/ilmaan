<?php

namespace App\Filament\Resources\PortfolioItems;

use App\Actions\Portfolio\PublishPortfolioItem;
use App\Enums\PortfolioStatus;
use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PortfolioItems\Pages\CreatePortfolioItem;
use App\Filament\Resources\PortfolioItems\Pages\EditPortfolioItem;
use App\Filament\Resources\PortfolioItems\Pages\ListPortfolioItems;
use App\Filament\Resources\PortfolioItems\RelationManagers\AlbumsRelationManager;
use App\Models\Entity;
use App\Models\PortfolioItem;
use App\Models\User;
use App\Support\EntitySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** CDC 10 admin: case studies with albums, consent before publication, views and hearts over 7 and 30 days. */
class PortfolioItemResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PortfolioItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'réalisation';

    protected static ?string $navigationLabel = 'Portfolio';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Réalisation')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
                TextInput::make('title')->label('Titre')->required()->maxLength(160)->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $get('slug') ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(120)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('entity_id', $get('entity_id'))),
                TextInput::make('client_name')->label('Client ou marque')->maxLength(120),
                Select::make('category')->label('Type')
                    ->options(fn (Get $get): array => self::listSetting($get('entity_id'), 'portfolio.categories')),
                TextInput::make('sector')->label('Secteur')->maxLength(80),
                DatePicker::make('realised_on')->label('Date')->native(false)->displayFormat('d/m/Y'),
                FileUpload::make('client_logo_path')->label('Logo du client (PNG, JPG ou WebP)')->image()->disk('portfolio')->directory('logos')
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(1024),
                Textarea::make('mission')->label('Mission')->rows(4)->maxLength(3000)->columnSpanFull(),
                TagsInput::make('deliverables')->label('Livrables')->placeholder('Ajouter un livrable'),
                TagsInput::make('tags')->label('Étiquettes')->placeholder('Ajouter une étiquette'),
            ]),
            Section::make('Témoignage')->columns(2)->schema([
                Textarea::make('testimonial')->label('Témoignage du client')->rows(3)->maxLength(1000),
                TextInput::make('testimonial_author')->label('Auteur (nom, fonction)')->maxLength(120),
            ]),
            Section::make('Publication')->schema([
                Checkbox::make('client_consent')->label('Accord de publication du client obtenu')
                    ->helperText('Obligatoire avant la publication (CDC 10).'),
                TextInput::make('sort_order')->label('Ordre d’affichage')->integer()->minValue(0)->default(0),
            ]),
            SeoSection::make('titre de la réalisation et nom de l’entité', 'début de la mission'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $since7 = now()->subDays(6)->toDateString();
        $since30 = now()->subDays(29)->toDateString();

        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withSum(['viewStats as views_7' => fn (Builder $q) => $q->where('day', '>=', $since7)], 'views')
                ->withSum(['viewStats as views_30' => fn (Builder $q) => $q->where('day', '>=', $since30)], 'views')
                ->withSum(['viewStats as visitors_30' => fn (Builder $q) => $q->where('day', '>=', $since30)], 'visitors')
                ->withCount('reactions'))
            ->columns([
                TextColumn::make('title')->label('Réalisation')->searchable()->description(fn (PortfolioItem $record): ?string => $record->client_name),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('category')->label('Type')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (PortfolioStatus $state): string => $state->label())
                    ->color(fn (PortfolioStatus $state): string => $state === PortfolioStatus::Published ? 'success' : 'gray'),
                TextColumn::make('views_7')->label('Vues 7 j')->numeric()->sortable()->default(0),
                TextColumn::make('views_30')->label('Vues 30 j')->numeric()->sortable()->default(0),
                TextColumn::make('visitors_30')->label('Visiteurs 30 j')->numeric()->sortable()->default(0),
                TextColumn::make('reactions_count')->label('Cœurs')->numeric()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(PortfolioStatus::options()),
                SelectFilter::make('entity_id')->label('Entité')->options(fn () => Entity::query()->accessibleBy(self::user())->pluck('name', 'id')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label(fn (PortfolioItem $record): string => $record->isPublished() ? 'Repasser en brouillon' : 'Publier')
            ->icon(fn (PortfolioItem $record) => $record->isPublished() ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedGlobeAlt)
            ->color(fn (PortfolioItem $record): string => $record->isPublished() ? 'gray' : 'success')
            ->requiresConfirmation()
            ->visible(fn (PortfolioItem $record): bool => self::user()->can('publish', $record))
            ->action(function (PortfolioItem $record): void {
                try {
                    app(PublishPortfolioItem::class)($record, ! $record->isPublished());
                    Notification::make()->success()->title($record->isPublished() ? 'Réalisation publiée.' : 'Réalisation repassée en brouillon.')->send();
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Publication impossible')->body((string) collect($e->errors())->flatten()->first())->persistent()->send();
                }
            });
    }

    /** @return array<string, string> */
    private static function listSetting(mixed $entityId, string $key): array
    {
        $entity = is_numeric($entityId) ? Entity::query()->find((int) $entityId) : null;
        $values = $entity !== null ? (new EntitySettings($entity))->list($key) : [];

        return collect($values)->filter(fn ($v): bool => is_string($v))->mapWithKeys(fn (string $v): array => [$v => $v])->all();
    }

    public static function getRelations(): array
    {
        return [AlbumsRelationManager::class];
    }

    /** @return Builder<PortfolioItem> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return PortfolioItem::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortfolioItems::route('/'),
            'create' => CreatePortfolioItem::route('/create'),
            'edit' => EditPortfolioItem::route('/{record}/edit'),
        ];
    }
}
