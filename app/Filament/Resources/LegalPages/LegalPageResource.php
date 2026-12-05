<?php

namespace App\Filament\Resources\LegalPages;

use App\Enums\LegalPageKey;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\LegalPages\Pages\CreateLegalPage;
use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Filament\Resources\LegalPages\Pages\ListLegalPages;
use App\Filament\Resources\LegalPages\RelationManagers\VersionsRelationManager;
use App\Models\Entity;
use App\Models\LegalPage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** CDC 6.1: legal pages with version history; group texts plus optional per-entity additions. */
class LegalPageResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = LegalPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?string $modelLabel = 'page légale';

    protected static ?string $pluralModelLabel = 'pages légales';

    protected static ?string $navigationLabel = 'Pages légales';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')->columns(2)->schema([
                Select::make('entity_id')->label('Portée')
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id'))
                    ->placeholder('Groupe (texte principal)')
                    ->required(fn (): bool => self::user()->accessibleEntityIds() !== null)
                    ->helperText('Une entité ajoute ses propres dispositions sous le texte du groupe.')
                    ->disabledOn('edit'),
                Select::make('key')->label('Page')->options(LegalPageKey::options())->required()->disabledOn('edit')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $get('entity_id')
                        ? $rule->where('entity_id', $get('entity_id'))
                        : $rule->whereNull('entity_id'))
                    ->validationMessages(['unique' => 'Cette page existe déjà pour cette portée.']),
                Textarea::make('seo_description')->label('Description pour les moteurs de recherche')->rows(2)->maxLength(160)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label('Page')->formatStateUsing(fn (LegalPageKey $state): string => $state->label()),
                TextColumn::make('entity.name')->label('Portée')->placeholder('Groupe'),
                TextColumn::make('in_force')->label('Version en vigueur')
                    ->state(function (LegalPage $record): string {
                        $version = $record->currentVersion();

                        return $version ? 'v'.$version->number.' du '.$version->published_at?->format('d/m/Y') : 'En rédaction';
                    })
                    ->badge()->color(fn (string $state): string => $state === 'En rédaction' ? 'warning' : 'success'),
                TextColumn::make('versions_count')->label('Versions')->counts('versions'),
            ])
            ->recordActions([
                EditAction::make()->label('Versions'),
                Action::make('open')->label('Voir en ligne')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (LegalPage $record): string => LegalPage::urlFor($record->key, $record->entity), shouldOpenInNewTab: true),
            ]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    /** @return Builder<LegalPage> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return LegalPage::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    public static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalPages::route('/'),
            'create' => CreateLegalPage::route('/create'),
            'edit' => EditLegalPage::route('/{record}/edit'),
        ];
    }
}
