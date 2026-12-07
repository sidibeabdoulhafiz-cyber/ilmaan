<?php

namespace App\Filament\Resources\DigitalProducts;

use App\Filament\Components\CoverSection;
use App\Filament\Components\PriceHelper;
use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\DigitalProducts\Pages\CreateDigitalProduct;
use App\Filament\Resources\DigitalProducts\Pages\EditDigitalProduct;
use App\Filament\Resources\DigitalProducts\Pages\ListDigitalProducts;
use App\Filament\Resources\DigitalProducts\RelationManagers\LicensesRelationManager;
use App\Models\DigitalProduct;
use App\Models\Entity;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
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
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** CDC 9.3: digital products (e.g. Job Starter), their private file, access link and licences. */
class DigitalProductResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = DigitalProduct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Academy';

    protected static ?string $modelLabel = 'produit numérique';

    protected static ?string $pluralModelLabel = 'produits numériques';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Produit')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id'))
                    ->default(fn () => Entity::query()->where('slug', 'academy')->value('id')),
                TextInput::make('title')->label('Titre')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, callable $get) => $rule->where('entity_id', $get('entity_id')))
                    ->helperText('Lettres minuscules, chiffres et tirets : /academy/produits/adresse.'),
                TextInput::make('tagline')->label('Promesse')->maxLength(200),
                Textarea::make('description')->label('Description')->rows(4)->maxLength(5000)->columnSpanFull(),
                TagsInput::make('features')->label('Ce que le client reçoit')->placeholder('Ajouter un élément')->columnSpanFull(),
            ]),
            Section::make('Prix')->schema([
                TextInput::make('price')->label('Prix (FCFA, tout compris)')->integer()->minValue(0)->live(debounce: 300)
                    ->helperText('Vide : pas de vente en ligne (codes d’accès seulement). 0 : gratuit, avec un compte.'),
                PriceHelper::make('price'),
            ]),
            Section::make('Accès')->columns(2)
                ->description('Ce que le client obtient après le paiement, dans son espace : le fichier, un lien, ou les deux.')
                ->schema([
                    FileUpload::make('file_path')->label('Fichier (PDF ou zip)')->disk('local')->directory('products')->visibility('private')
                        ->acceptedFileTypes(['application/pdf', 'application/zip', 'application/x-zip-compressed'])->maxSize(51200)
                        ->helperText('Jamais public : téléchargé par un lien valable 10 minutes.'),
                    TextInput::make('max_downloads')->label('Téléchargements par client')->integer()->minValue(1)->maxValue(100)
                        ->helperText('Vide : sans limite.'),
                    TextInput::make('access_url')->label('Lien d’accès (boîte à outils, dossier en ligne…)')->url()->maxLength(2048)
                        ->helperText('Visible seulement des clients qui ont le produit.')->columnSpanFull(),
                    Textarea::make('access_instructions')->label('Mode d’emploi affiché au client')->rows(3)->maxLength(2000)->columnSpanFull(),
                ]),
            CoverSection::make('Elle montre le produit sur sa page et sur sa carte : aperçu, maquette ou capture.'),
            Section::make('Publication')->columns(2)->schema([
                Toggle::make('is_published')->label('Publié')->disabled(fn (): bool => ! self::user()->can('products.publish')),
                TextInput::make('sort_order')->label('Ordre')->integer()->default(0),
            ]),
            SeoSection::make('titre du produit et nom de l’entité', 'promesse du produit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->label('Produit')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (?int $state): string => $state === 0 ? 'Gratuit' : Money::fcfa($state))->placeholder('Codes seulement'),
                TextColumn::make('active_licenses_count')->label('Clients')->counts(['licenses as active_licenses_count' => fn (Builder $q) => $q->where('status', 'active')]),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    /** @return Builder<DigitalProduct> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return DigitalProduct::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getRelations(): array
    {
        return [LicensesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDigitalProducts::route('/'),
            'create' => CreateDigitalProduct::route('/create'),
            'edit' => EditDigitalProduct::route('/{record}/edit'),
        ];
    }
}
