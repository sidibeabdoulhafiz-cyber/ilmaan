<?php

namespace App\Filament\Resources\PaymentProofs;

use App\Actions\Billing\ReviewPaymentProof;
use App\Enums\ProofStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\PaymentProofs\Pages\ListPaymentProofs;
use App\Models\PaymentProof;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** CDC 12, plan B: Mobile Money transfers declared by clients, to check on the account before accepting. */
class PaymentProofResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = PaymentProof::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?string $modelLabel = 'transfert à vérifier';

    protected static ?string $pluralModelLabel = 'transferts à vérifier';

    protected static ?string $navigationLabel = 'Transferts à vérifier';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = PaymentProof::query()->where('status', ProofStatus::Pending->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('invoice', 'user'))
            ->columns([
                TextColumn::make('created_at')->label('Reçu le')->dateTime('d/m/Y H:i'),
                TextColumn::make('invoice.number')->label('Facture')->searchable()->description(fn (PaymentProof $record): string => $record->user->name),
                TextColumn::make('amount')->label('Montant attendu')->formatStateUsing(fn (int $state): string => Money::fcfa($state)),
                TextColumn::make('operator')->label('Service')->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('reference')->label('Référence')->searchable()->copyable(),
                TextColumn::make('status')->label('État')->badge()->formatStateUsing(fn (ProofStatus $state): string => $state->label())
                    ->color(fn (ProofStatus $state): string => match ($state) {
                        ProofStatus::Pending => 'warning',
                        ProofStatus::Approved => 'success',
                        ProofStatus::Rejected => 'danger',
                    })
                    ->description(fn (PaymentProof $record): ?string => $record->rejection_reason),
            ])
            ->filters([
                SelectFilter::make('status')->label('État')->options(collect(ProofStatus::cases())->mapWithKeys(fn (ProofStatus $s) => [$s->value => $s->label()])->all())
                    ->default(ProofStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('screenshot')->label('Voir la capture')->icon(Heroicon::OutlinedPhoto)->color('gray')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Fermer')
                    ->modalContent(fn (PaymentProof $record): HtmlString => new HtmlString(
                        '<img src="'.e(route('admin.payment-proofs.file', $record)).'" alt="Capture du transfert" style="max-width:100%;max-height:70vh;margin:auto;display:block;border-radius:8px">'
                    )),
                Action::make('approve')->label('Accepter')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (PaymentProof $record): bool => $record->status === ProofStatus::Pending)
                    ->authorize('update')->requiresConfirmation()
                    ->modalHeading('Accepter ce transfert ?')
                    ->modalDescription(fn (PaymentProof $record): string => 'Vérifiez d’abord sur le compte '.$record->operator->label().' qu’un transfert de '.Money::fcfa($record->amount).' portant la référence '.$record->reference.' est bien arrivé. La facture sera alors payée et le client prévenu.')
                    ->action(function (PaymentProof $record): void {
                        app(ReviewPaymentProof::class)->approve($record, self::user());
                        Notification::make()->title('Transfert accepté : facture payée')->success()->send();
                    }),
                Action::make('reject')->label('Refuser')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (PaymentProof $record): bool => $record->status === ProofStatus::Pending)
                    ->authorize('update')
                    ->schema([Textarea::make('reason')->label('Raison, envoyée au client')->required()->maxLength(300)
                        ->placeholder('Aucun transfert reçu avec cette référence.')])
                    ->action(function (PaymentProof $record, array $data): void {
                        app(ReviewPaymentProof::class)->reject($record, self::user(), (string) $data['reason']);
                        Notification::make()->title('Transfert refusé : le client est prévenu')->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ListPaymentProofs::route('/')];
    }
}
