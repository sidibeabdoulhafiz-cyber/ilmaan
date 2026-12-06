<?php

namespace App\Filament\Resources\RewardRules;

use App\Enums\Audience;
use App\Enums\RewardBeneficiary;
use App\Enums\RewardKind;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\RewardRules\Pages\ManageRewardRules;
use App\Models\Entity;
use App\Models\PartnerTier;
use App\Models\RewardRule;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 11.2: what a paying referral earns. Every value is chosen by ILMAAN (the CDC table is illustrative). */
class RewardRuleResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = RewardRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'règle de récompense';

    protected static ?string $pluralModelLabel = 'règles de récompense';

    protected static ?string $navigationLabel = 'Règles de récompense';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $allEntities = self::user()->accessibleEntityIds() === null;

        return $schema->components([
            Fieldset::make('La récompense')->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required()->maxLength(120)->placeholder('Crédit au parrain — Creative'),
                Select::make('beneficiary')->label('Pour qui')->options(RewardBeneficiary::options())->required()->live()
                    ->default(RewardBeneficiary::Referrer->value),
                Select::make('kind')->label('Calcul')->options(RewardKind::options())->required()->live()->default(RewardKind::Credit->value)
                    ->helperText('La récompense est versée en crédit ILMAAN.'),
                TextInput::make('amount')->label('Montant')->integer()->minValue(1)->suffix('FCFA')
                    ->required(fn (Get $get): bool => $get('kind') === RewardKind::Credit->value)
                    ->visible(fn (Get $get): bool => $get('kind') === RewardKind::Credit->value),
                TextInput::make('percent')->label('Pourcentage du paiement')->integer()->minValue(1)->maxValue(100)->suffix('%')
                    ->required(fn (Get $get): bool => $get('kind') === RewardKind::Commission->value)
                    ->visible(fn (Get $get): bool => $get('kind') === RewardKind::Commission->value),
                TextInput::make('max_amount')->label('Plafond par récompense')->integer()->minValue(1)->suffix('FCFA')->placeholder('Aucun')
                    ->visible(fn (Get $get): bool => $get('kind') === RewardKind::Commission->value),
            ]),
            Fieldset::make('Conditions')->columns(2)->schema([
                Select::make('audience')->label('Parrain concerné')->options(Audience::options())->required()->live()->default(Audience::All->value)
                    ->helperText('« Partenaires » : seulement quand le parrain est un partenaire validé.'),
                Select::make('partner_tier_id')->label('Au palier (facultatif)')->options(fn (): array => PartnerTier::query()->orderBy('min_referrals')->pluck('name', 'id')->all())
                    ->placeholder('Tous les paliers')->helperText('La règle s’applique quand le partenaire est à ce palier ; chaque palier peut avoir sa propre règle.')
                    ->visible(fn (Get $get): bool => $get('audience') === Audience::Partners->value),
                Select::make('entity_id')->label('Paiement à l’entité')->required(! $allEntities)
                    ->placeholder($allEntities ? 'Toutes les entités' : null)
                    ->options(fn (): array => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all()),
                TextInput::make('min_invoice_amount')->label('Premier paiement d’au moins')->integer()->minValue(0)->suffix('FCFA'),
                TextInput::make('nth_referral')->label('Palier : au Ne filleul ayant payé')->integer()->minValue(1)->maxValue(1000)->placeholder('À chaque filleul')
                    ->helperText('Par exemple 3 : récompense au 3e filleul ayant payé.')
                    ->visible(fn (Get $get): bool => $get('beneficiary') === RewardBeneficiary::Referrer->value),
                TextInput::make('validity_days')->label('Crédit valable (jours)')->integer()->minValue(1)->maxValue(3650)->placeholder('Sans limite'),
                Toggle::make('is_active')->label('Active')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->weight('bold'),
                TextColumn::make('beneficiary')->label('Pour')->formatStateUsing(fn (RewardBeneficiary $state): string => $state->label()),
                TextColumn::make('summary')->label('Récompense')->state(fn (RewardRule $record): string => $record->summary()),
                TextColumn::make('audience')->label('Parrain')->formatStateUsing(fn (Audience $state, RewardRule $record): string => $state->label().($record->partnerTier ? ' · '.$record->partnerTier->name : '')),
                TextColumn::make('entity.name')->label('Entité')->placeholder('Toutes'),
                TextColumn::make('nth_referral')->label('Palier')->formatStateUsing(fn (?int $state): string => $state ? $state.'e filleul' : '')->placeholder('Chaque filleul'),
                TextColumn::make('grants_sum_amount')->label('Récompenses')->sum('grants', 'amount')->formatStateUsing(fn (?int $state): string => Money::fcfa((int) $state)),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /** @return Builder<RewardRule> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return RewardRule::query()->with('entity', 'partnerTier')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageRewardRules::route('/')];
    }
}
