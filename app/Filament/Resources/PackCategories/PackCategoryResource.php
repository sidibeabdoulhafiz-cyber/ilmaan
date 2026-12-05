<?php

namespace App\Filament\Resources\PackCategories;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PackCategories\Pages\ManagePackCategories;
use App\Models\Entity;
use App\Models\PackCategory;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** Families of packs (branding, tournament graphics…), each shown as its own group on the site. */
class PackCategoryResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PackCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Creative';

    protected static ?string $modelLabel = 'catégorie de packs';

    protected static ?string $pluralModelLabel = 'catégories de packs';

    protected static ?string $navigationLabel = 'Catégories de packs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('entity_id')->label('Entité')->required()->live()
                ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
            TextInput::make('name')->label('Nom')->required()->maxLength(80)->placeholder('Infographie spécial tournoi'),
            TextInput::make('slug')->label('Identifiant')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id'))),
            TextInput::make('tagline')->label('Phrase d’introduction')->maxLength(160),
            Select::make('briefTemplates')->label('Questionnaires de brief proposés')->multiple()->preload()
                ->relationship('briefTemplates', 'name', fn (Builder $query, callable $get) => $query->where('entity_id', $get('entity_id')))
                ->helperText('Après le choix d’un pack de cette catégorie, seuls ces questionnaires sont proposés. Vide : tous.'),
            TextInput::make('sort_order')->label('Ordre')->integer()->minValue(0)->default(0),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Catégorie')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('packs_count')->label('Packs')->counts('packs'),
                TextColumn::make('briefTemplates.name')->label('Questionnaires')->badge()->placeholder('Tous'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /** @return Builder<PackCategory> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return PackCategory::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManagePackCategories::route('/')];
    }
}
