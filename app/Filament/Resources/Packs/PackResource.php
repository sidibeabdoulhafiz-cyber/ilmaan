<?php

namespace App\Filament\Resources\Packs;

use App\Enums\TrackingMode;
use App\Filament\Components\CoverSection;
use App\Filament\Components\PriceHelper;
use App\Filament\Components\SeoSection;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Packs\Pages\CreatePack;
use App\Filament\Resources\Packs\Pages\EditPack;
use App\Filament\Resources\Packs\Pages\ListPacks;
use App\Models\BriefTemplate;
use App\Models\Entity;
use App\Models\Pack;
use App\Models\PackCategory;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use UnitEnum;

class PackResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Pack::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Creative';

    protected static ?string $modelLabel = 'pack';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pack')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required()->live()
                    ->options(fn () => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->pluck('name', 'id')),
                Select::make('pack_category_id')->label('Catégorie')
                    ->options(fn (callable $get) => PackCategory::query()->where('entity_id', $get('entity_id'))->orderBy('sort_order')->pluck('name', 'id'))
                    ->rule(fn (callable $get) => Rule::exists('pack_categories', 'id')->where('entity_id', $get('entity_id')))
                    ->helperText('Les packs sont regroupés par catégorie sur le site.'),
                Select::make('brief_template_id')->label('Questionnaire du brief')
                    ->options(fn (callable $get) => BriefTemplate::query()->where('entity_id', $get('entity_id'))->orderBy('sort_order')->pluck('name', 'id'))
                    ->rule(fn (callable $get) => Rule::exists('brief_templates', 'id')->where('entity_id', $get('entity_id')))
                    ->helperText('Le client qui choisit ce pack arrive directement sur ce questionnaire. Vide : celui de la catégorie s’il n’y en a qu’un, sinon le client choisit.'),
                TextInput::make('name')->label('Nom')->required()->maxLength(80),
                TextInput::make('slug')->label('Adresse')->required()->regex('/^[a-z0-9-]+$/')->maxLength(80),
                TextInput::make('tagline')->label('Promesse')->maxLength(160),
                Textarea::make('description')->label('Description')->rows(3)->columnSpanFull(),
                TagsInput::make('features')->label('Contenu du pack')->placeholder('Ajouter un livrable')->columnSpanFull(),
            ]),
            Section::make('Prix')->schema([
                TextInput::make('price')->label('Prix affiché (FCFA, tout compris)')->integer()->minValue(0)
                    ->live(debounce: 300)
                    ->helperText('Vide : « sur devis ».'),
                PriceHelper::make('price'),
            ]),
            Section::make('Production')->columns(3)->schema([
                TextInput::make('delivery_label')->label('Délai affiché')->maxLength(40),
                TextInput::make('volume_label')->label('Volume affiché')->maxLength(80)->placeholder('15 créations maximum'),
                TextInput::make('delivery_days')->label('Délai max (jours ouvrés)')->integer()->minValue(1),
                TextInput::make('logo_proposals')->label('Propositions de logo')->integer()->minValue(0),
                TextInput::make('revisions_included')->label('Révisions incluses')->integer()->minValue(0)->required()->default(2),
                TextInput::make('extra_revision_price')->label('Révision supplémentaire (FCFA)')->integer()->minValue(0)->helperText('Vide : sur devis.'),
                Select::make('tracking_mode')->label('Mode de suivi')->options(TrackingMode::options())->default(TrackingMode::LightPreview->value)->required(),
            ]),
            Section::make('Options')->schema([
                Repeater::make('options')->hiddenLabel()->relationship()->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('name')->label('Option')->required(),
                        TextInput::make('price')->label('Prix (FCFA)')->integer()->minValue(0),
                    ])->columns(2)->defaultItems(0),
            ]),
            CoverSection::make('Elle illustre le pack sur sa page et sur sa carte : un exemple de réalisation fait toujours mieux qu’un texte.'),
            Section::make('Publication')->columns(3)->schema([
                Toggle::make('is_featured')->label('Mis en avant'),
                Toggle::make('is_published')->label('Publié')->disabled(fn (): bool => ! self::user()->can('packs.publish')),
                TextInput::make('sort_order')->label('Ordre')->integer()->default(0),
            ]),
            SeoSection::make('nom du pack et nom de l’entité', 'promesse du pack'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Pack')->searchable(),
                TextColumn::make('category.name')->label('Catégorie')->placeholder('—'),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('price')->label('Prix')->formatStateUsing(fn (?int $state) => Money::fcfa($state))->placeholder('Sur devis'),
                TextColumn::make('delivery_label')->label('Délai'),
                TextColumn::make('revisions_included')->label('Révisions'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->filters([
                SelectFilter::make('pack_category_id')->label('Catégorie')->relationship('category', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }

    /** @return Builder<Pack> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Pack::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPacks::route('/'),
            'create' => CreatePack::route('/create'),
            'edit' => EditPack::route('/{record}/edit'),
        ];
    }
}
