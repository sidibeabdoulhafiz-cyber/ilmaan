<?php

namespace App\Filament\Resources\PartnerTiers;

use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PartnerTiers\Pages\ManagePartnerTiers;
use App\Models\PartnerTier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** CDC 11.3: tiers (for example Bronze, Argent, Or) by validated referrals. */
class PartnerTierResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PartnerTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'palier';

    protected static ?string $pluralModelLabel = 'paliers partenaires';

    protected static ?string $navigationLabel = 'Paliers partenaires';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(60)->placeholder('Argent'),
            TextInput::make('min_referrals')->label('À partir de (parrainages validés)')->integer()->minValue(0)->maxValue(10000)->required()
                ->unique(ignoreRecord: true),
            Textarea::make('perks')->label('Avantages affichés au partenaire')->rows(3)->maxLength(1000)
                ->helperText('Le texte montré au partenaire. Les récompenses elles-mêmes se règlent dans Règles de récompense et Codes promo (public « Partenaires », palier).'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('min_referrals')
            ->columns([
                TextColumn::make('name')->label('Nom')->weight('bold'),
                TextColumn::make('min_referrals')->label('À partir de'),
                TextColumn::make('perks')->label('Avantages')->limit(80)->placeholder('—'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePartnerTiers::route('/')];
    }
}
