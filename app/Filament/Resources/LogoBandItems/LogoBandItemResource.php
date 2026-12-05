<?php

namespace App\Filament\Resources\LogoBandItems;

use App\Enums\LogoType;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\LogoBandItems\Pages\ManageLogoBandItems;
use App\Models\Entity;
use App\Models\LogoBandItem;
use App\Models\PortfolioItem;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 6.5: client and partner logos for the scrolling band of each entity, with display consent before publication. */
class LogoBandItemResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = LogoBandItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'logo';

    protected static ?string $pluralModelLabel = 'clients et partenaires';

    protected static ?string $navigationLabel = 'Clients et partenaires';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom de la marque')->required()->maxLength(120),
            FileUpload::make('logo_path')->label('Logo')->required()->image()
                ->disk('site')->directory(LogoBandItem::UPLOADS)->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(4096)
                ->helperText('PNG ou WebP sur fond transparent de préférence. Il est allégé automatiquement.'),
            Toggle::make('logo_on_dark')->label('Logo clair : l’afficher sur un fond foncé')
                ->helperText('Détecté à l’envoi du logo ; modifiable.'),
            Select::make('type')->label('Type')->options(LogoType::options())->required()->default(LogoType::Client->value),
            Select::make('entities')->label('Affiché sur')->relationship('entities', 'name',
                fn (Builder $query) => $query->when(self::user()->accessibleEntityIds(), fn (Builder $q, array $ids) => $q->whereIn('entities.id', $ids))->orderBy('sort_order'))
                ->multiple()->preload()->required(),
            TextInput::make('url')->label('Lien (facultatif)')->url()->maxLength(2048)->placeholder('https://…'),
            Select::make('portfolio_item_id')->label('Ou réalisation du portfolio (facultatif)')->searchable()
                ->options(fn (): array => PortfolioItem::query()->whereIn('entity_id', Entity::query()->accessibleBy(self::user())->pluck('id'))
                    ->orderBy('title')->pluck('title', 'id')->all())
                ->helperText('Un clic sur le logo ouvre cette réalisation si elle est publiée, sinon le lien ci-dessus.'),
            TextInput::make('sort_order')->label('Ordre')->integer()->minValue(0)->default(0),
            Checkbox::make('display_consent')->label('Accord d’affichage obtenu auprès de la marque')->live(),
            Toggle::make('is_published')->label('Publié')
                ->visible(fn (?LogoBandItem $record): bool => $record === null ? self::user()->can('portfolio.publish') : self::user()->can('publish', $record))
                ->rules([
                    fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if ($value && ! $get('display_consent')) {
                            $fail('Cochez l’accord d’affichage avant de publier ce logo.');
                        }
                    },
                ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('site')->height(32),
                TextColumn::make('name')->label('Marque')->searchable(),
                TextColumn::make('type')->label('Type')->formatStateUsing(fn (LogoType $state): string => $state->label()),
                TextColumn::make('entities.name')->label('Affiché sur')->badge(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->state(fn (LogoBandItem $record): string => match (true) {
                        ! $record->display_consent => 'Accord manquant',
                        $record->is_published => 'Publié',
                        default => 'Brouillon',
                    }),
            ])
            ->filters([SelectFilter::make('type')->label('Type')->options(LogoType::options())])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /** @return Builder<LogoBandItem> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return LogoBandItem::query()->with('entities')
            ->when($ids !== null, fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereHas('entities', fn (Builder $e) => $e->whereIn('entities.id', $ids))->orWhereDoesntHave('entities')));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageLogoBandItems::route('/')];
    }
}
