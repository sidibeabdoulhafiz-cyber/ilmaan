<?php

namespace App\Filament\Resources\Payments;

use App\Actions\Billing\ConfirmPayment;
use App\Enums\PaymentStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\GatewayException;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Read-only payment journal; "Revérifier" asks the provider again (CDC 12). */
class PaymentResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?string $modelLabel = 'paiement';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('invoice.number')->label('Facture')->searchable(),
                TextColumn::make('invoice.client.name')->label('Client'),
                TextColumn::make('amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::fcfa($state)),
                TextColumn::make('net_amount')->label('Net reçu')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Success => 'success',
                        PaymentStatus::Pending => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('provider_payment_id')->label('Référence')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('gateway')->label('Passerelle')->formatStateUsing(fn (string $state): string => $state === 'manual' ? 'Transfert vérifié' : $state)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $s): array => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('verify')->label('Revérifier')->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Pending)
                    ->action(function (Payment $record): void {
                        try {
                            $status = app(ConfirmPayment::class)($record)->status;
                            Notification::make()->info()->title('Statut : '.$status->label())->send();
                        } catch (GatewayException) {
                            Notification::make()->danger()->title('Le prestataire ne répond pas. Réessayez plus tard.')->send();
                        }
                    }),
            ]);
    }

    /** @return Builder<Payment> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Payment::query()->with('invoice.client')
            ->when($ids !== null, fn (Builder $q) => $q->whereHas('invoice', fn (Builder $i) => $i->whereIn('entity_id', $ids)));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ListPayments::route('/')];
    }
}
