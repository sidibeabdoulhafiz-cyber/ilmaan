<?php

namespace App\Filament\Resources\RewardGrants;

use App\Actions\Referrals\AcquireReward;
use App\Enums\RewardGrantStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\RewardGrants\Pages\ManageRewardGrants;
use App\Models\RewardGrant;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** CDC 11.2: rewards earned, with the team's validation of those held by the anti-fraud checks. */
class RewardGrantResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = RewardGrant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Parrainage';

    protected static ?string $modelLabel = 'récompense';

    protected static ?string $pluralModelLabel = 'récompenses';

    protected static ?string $navigationLabel = 'Récompenses';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = RewardGrant::query()->where('status', RewardGrantStatus::Pending->value)->where('needs_review', true)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('beneficiary.name')->label('Bénéficiaire')->searchable()->description(fn (RewardGrant $record): string => $record->beneficiary->email),
                TextColumn::make('amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::fcfa($state)),
                TextColumn::make('rule.name')->label('Règle'),
                TextColumn::make('referral.referee.name')->label('Filleul'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (RewardGrantStatus $state): string => $state->label()),
                IconColumn::make('needs_review')->label('À vérifier')->boolean(),
                TextColumn::make('review_reason')->label('Motif')->placeholder('—')->wrap(),
                TextColumn::make('available_at')->label('Acquise à partir du')->date('d/m/Y'),
            ])
            ->filters([
                TernaryFilter::make('needs_review')->label('À vérifier'),
                SelectFilter::make('status')->label('Statut')->options(RewardGrantStatus::options()),
            ])
            ->recordActions([
                Action::make('approve')->label('Valider')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (RewardGrant $record): bool => $record->isPending() && $record->needs_review)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('La récompense devient du crédit à la fin du délai de sécurité.')
                    ->action(function (RewardGrant $record): void {
                        $record->forceFill(['needs_review' => false, 'reviewed_by' => self::user()->id, 'reviewed_at' => now()])->save();
                        app(AcquireReward::class)($record);
                    }),
                Action::make('cancel')->label('Annuler')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (RewardGrant $record): bool => $record->isPending())
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('La récompense ne sera pas versée. Cette action est définitive.')
                    ->action(fn (RewardGrant $record) => $record->forceFill([
                        'status' => RewardGrantStatus::Cancelled, 'needs_review' => false,
                        'reviewed_by' => self::user()->id, 'reviewed_at' => now(),
                    ])->save()),
            ]);
    }

    /** @return Builder<RewardGrant> */
    public static function getEloquentQuery(): Builder
    {
        return RewardGrant::query()->whereNotNull('referral_id')->with('beneficiary', 'rule', 'referral.referee');
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ManageRewardGrants::route('/')];
    }
}
