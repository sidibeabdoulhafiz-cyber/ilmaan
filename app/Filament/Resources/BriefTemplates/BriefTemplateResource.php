<?php

namespace App\Filament\Resources\BriefTemplates;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\BriefTemplates\Pages\CreateBriefTemplate;
use App\Filament\Resources\BriefTemplates\Pages\EditBriefTemplate;
use App\Filament\Resources\BriefTemplates\Pages\ListBriefTemplates;
use App\Filament\Resources\Forms\FormResource;
use App\Models\BriefTemplate;
use App\Models\Entity;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 8.2: brief templates per service — questions, order, conditions, help and examples. */
class BriefTemplateResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = BriefTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Demandes';

    protected static ?string $modelLabel = 'modèle de brief';

    protected static ?string $pluralModelLabel = 'modèles de brief';

    protected static ?string $navigationLabel = 'Modèles de brief';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return self::user()->can('briefs.update');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Modèle')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
                TextInput::make('name')->label('Prestation')->required()->maxLength(120),
                TextInput::make('slug')->label('Identifiant')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)->helperText('Nom technique du modèle, unique : lettres minuscules, chiffres et tirets (ex. logo).'),
                TextInput::make('description')->label('Description courte')->maxLength(255),
                Toggle::make('is_active')->label('Actif')->default(true),
                TextInput::make('sort_order')->label('Ordre')->integer()->default(0),
            ]),
            Section::make('Questions')->description('Une question par écran sur mobile, dans cet ordre.')->schema([
                Repeater::make('questions')->hiddenLabel()->relationship()->orderColumn('sort_order')
                    ->itemLabel(fn (array $state): string => trim(($state['section'] ?? '').' — '.($state['label'] ?? ''), ' —'))
                    ->collapsible()->collapsed()
                    ->schema([
                        TextInput::make('section')->label('Rubrique')->required()->maxLength(80)->helperText('Les questions d’une même rubrique sont regroupées (ex. Votre entreprise).'),
                        ...FormResource::fieldSchema(),
                        TextInput::make('example')->label('Exemple')->maxLength(255)->helperText('Affiché en gris dans la case du client pour l’aider à répondre.')->columnSpanFull(),
                    ])->columns(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Prestation'),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('questions_count')->counts('questions')->label('Questions'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    /** @return Builder<BriefTemplate> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return BriefTemplate::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBriefTemplates::route('/'),
            'create' => CreateBriefTemplate::route('/create'),
            'edit' => EditBriefTemplate::route('/{record}/edit'),
        ];
    }
}
