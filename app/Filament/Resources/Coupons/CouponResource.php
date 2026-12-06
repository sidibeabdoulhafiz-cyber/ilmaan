<?php

namespace App\Filament\Resources\Coupons;

use App\Enums\Audience;
use App\Enums\CouponType;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use App\Models\Entity;
use App\Models\PartnerTier;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** CDC 11.1: simple promo codes, used by clients on a quote before accepting it. */
class CouponResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?string $modelLabel = 'code promo';

    protected static ?string $pluralModelLabel = 'codes promo';

    protected static ?string $navigationLabel = 'Codes promo';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        $allEntities = self::user()->accessibleEntityIds() === null;

        return $schema->components([
            Fieldset::make('Le code')->columns(2)->schema([
                TextInput::make('code')->label('Code')->required()->maxLength(30)->regex('/^[A-Za-z0-9_-]+$/')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, ?string $state) => $rule->where('code', Coupon::normalize($state)))
                    ->helperText('Lettres, chiffres, - ou _. Le client peut l’écrire en minuscules.')
                    ->dehydrateStateUsing(fn (?string $state): string => Coupon::normalize($state)),
                TextInput::make('label')->label('Nom interne (facultatif)')->maxLength(120)->placeholder('Rentrée 2027'),
                Select::make('type')->label('Avantage')->options(CouponType::options())->required()->live()->default(CouponType::Percent->value),
                TextInput::make('value')->label(fn (Get $get): string => $get('type') === CouponType::Fixed->value ? 'Montant (FCFA)' : 'Pourcentage')
                    ->integer()->minValue(1)->required(fn (Get $get): bool => $get('type') !== CouponType::FreeService->value)
                    ->maxValue(fn (Get $get): ?int => $get('type') === CouponType::Percent->value ? 100 : null)
                    ->suffix(fn (Get $get): string => $get('type') === CouponType::Fixed->value ? 'FCFA' : '%')
                    ->visible(fn (Get $get): bool => $get('type') !== CouponType::FreeService->value),
                TextInput::make('free_service')->label('Prestation offerte')->maxLength(120)->placeholder('Une déclinaison réseaux sociaux')
                    ->required(fn (Get $get): bool => $get('type') === CouponType::FreeService->value)
                    ->visible(fn (Get $get): bool => $get('type') === CouponType::FreeService->value),
            ]),
            Fieldset::make('Où il s’applique')->columns(2)->schema([
                Select::make('entity_id')->label('Entité')->required(! $allEntities)
                    ->placeholder($allEntities ? 'Toutes les entités' : null)
                    ->options(fn (): array => Entity::query()->accessibleBy(self::user())->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->live(),
                Select::make('packs')->label('Packs (facultatif)')->multiple()->preload()
                    ->relationship('packs', 'name', fn (Builder $query, Get $get) => $query->when($get('entity_id'), fn (Builder $q, mixed $id) => $q->where('entity_id', $id))->orderBy('name'))
                    ->helperText('Vide : tous les packs et devis de l’entité.'),
                TextInput::make('min_amount')->label('Montant minimum du devis')->integer()->minValue(0)->suffix('FCFA'),
                Toggle::make('first_order_only')->label('Réservé à une première commande'),
                Select::make('audience')->label('Public')->options(Audience::options())->required()->live()->default(Audience::All->value),
                Select::make('partner_tier_id')->label('À partir du palier (facultatif)')->options(fn (): array => PartnerTier::query()->orderBy('min_referrals')->pluck('name', 'id')->all())
                    ->placeholder('Tous les partenaires')->helperText('Remise réservée aux partenaires qui ont atteint ce palier.')
                    ->visible(fn (Get $get): bool => $get('audience') === Audience::Partners->value),
            ]),
            Fieldset::make('Limites')->columns(2)->schema([
                TextInput::make('max_uses')->label('Utilisations au total')->integer()->minValue(1)->placeholder('Illimité'),
                TextInput::make('max_uses_per_client')->label('Utilisations par client')->integer()->minValue(1)->default(1)->required(),
                DateTimePicker::make('starts_at')->label('Valable à partir du')->seconds(false),
                DateTimePicker::make('ends_at')->label('Valable jusqu’au')->seconds(false)->after('starts_at'),
                Toggle::make('is_active')->label('Actif')->default(true),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->copyable()->weight('bold'),
                TextColumn::make('benefit')->label('Avantage')->state(fn (Coupon $record): string => $record->benefit()),
                TextColumn::make('entity.name')->label('Entité')->placeholder('Toutes'),
                TextColumn::make('redemptions_count')->label('Utilisations')->counts('redemptions')
                    ->formatStateUsing(fn (int $state, Coupon $record): string => $state.($record->max_uses ? ' / '.$record->max_uses : '')),
                TextColumn::make('redemptions_sum_discount')->label('Remises accordées')->sum('redemptions', 'discount')
                    ->formatStateUsing(fn (?int $state): string => Money::fcfa((int) $state)),
                TextColumn::make('ends_at')->label('Jusqu’au')->date('d/m/Y')->placeholder('—'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /** @return Builder<Coupon> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Coupon::query()->with('entity')->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageCoupons::route('/')];
    }
}
