<?php

namespace App\Filament\Resources\Referrals;

use App\Enums\ReferralStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Referrals\Pages\ListReferrals;
use App\Models\Referral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** CDC 11.2: who brought whom, and where each referral stands. Also the log of refused self-referrals. */
class ReferralResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Referral::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'filleul';

    protected static ?string $pluralModelLabel = 'filleuls';

    protected static ?string $navigationLabel = 'Filleuls';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('referee.name')->label('Filleul')->searchable()->description(fn (Referral $record): string => $record->referee->email),
                TextColumn::make('referrer.name')->label('Parrain')->searchable(),
                TextColumn::make('referralCode.code')->label('Code'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (ReferralStatus $state): string => $state->label()),
                TextColumn::make('note')->label('Remarque')->placeholder('—')->wrap(),
                TextColumn::make('created_at')->label('Inscrit le')->date('d/m/Y'),
                TextColumn::make('qualified_at')->label('Payé le')->date('d/m/Y')->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(ReferralStatus::options())]);
    }

    /** @return Builder<Referral> */
    public static function getEloquentQuery(): Builder
    {
        return Referral::query()->with('referee', 'referrer', 'referralCode');
    }

    public static function getPages(): array
    {
        return ['index' => ListReferrals::route('/')];
    }
}
