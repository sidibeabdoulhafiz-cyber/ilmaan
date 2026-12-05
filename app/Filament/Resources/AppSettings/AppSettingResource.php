<?php

namespace App\Filament\Resources\AppSettings;

use App\Filament\Resources\AppSettings\Pages\CreateAppSetting;
use App\Filament\Resources\AppSettings\Pages\EditAppSetting;
use App\Filament\Resources\AppSettings\Pages\ListAppSettings;
use App\Models\AppSetting;
use App\Models\Entity;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Advanced raw editor (JSON), kept for the administrator only. Day-to-day editing goes through
 * "Contenus du site" on each entity (EditEntityContent).
 */
class AppSettingResource extends Resource
{
    protected static ?string $model = AppSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Groupe';

    protected static ?string $modelLabel = 'réglage';

    protected static ?string $pluralModelLabel = 'réglages avancés';

    protected static ?string $navigationLabel = 'Réglages avancés';

    protected static ?int $navigationSort = 99;

    public static function canAccess(): bool
    {
        return Auth::guard('staff')->user() instanceof User && self::user()->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entity_id')->label('Entité')->placeholder('Commun à tout le groupe')
                ->options(fn () => Entity::query()->accessibleBy(self::user())->orderBy('sort_order')->pluck('name', 'id'))
                ->required(fn (): bool => self::user()->accessibleEntityIds() !== null),
            TextInput::make('key')->label('Clé')->required()->regex('/^[a-z0-9_.-]+$/')->maxLength(100),
            TextInput::make('group')->label('Groupe')->required()->maxLength(40),
            Textarea::make('value')->label('Valeur (JSON)')->rows(16)->columnSpanFull()->json()
                ->formatStateUsing(fn (mixed $state): string => (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                ->dehydrateStateUsing(fn (?string $state): mixed => $state === null ? null : json_decode($state, true)),
        ]);
    }

    public static function table(Table $table): Table
    {
        // Settings groups grow with every module (CDC 6.3): one page shows them all.
        return $table->paginationPageOptions([50, 100])->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('entity.name')->label('Entité')->placeholder('Groupe'),
                TextColumn::make('key')->label('Clé')->searchable(),
                TextColumn::make('updated_at')->label('Modifié le')->dateTime('d/m/Y H:i'),
            ])
            ->filters([SelectFilter::make('entity_id')->label('Entité')->relationship('entity', 'name')])
            ->recordActions([EditAction::make()]);
    }

    /** @return Builder<AppSetting> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return AppSetting::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppSettings::route('/'),
            'create' => CreateAppSetting::route('/create'),
            'edit' => EditAppSetting::route('/{record}/edit'),
        ];
    }
}
