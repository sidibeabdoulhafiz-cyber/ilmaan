<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/** Invoices are issued from quotes (deposit, balance); a paid invoice is never modified. */
class InvoiceResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?string $modelLabel = 'facture';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('N°')->searchable(),
                TextColumn::make('client.name')->label('Client')->searchable(),
                TextColumn::make('entity.name')->label('Entité'),
                TextColumn::make('quote.number')->label('Devis'),
                TextColumn::make('kind')->label('Type')->formatStateUsing(fn (InvoiceKind $state): string => $state->label()),
                TextColumn::make('amount')->label('Montant')->formatStateUsing(fn (int $state): string => Money::fcfa($state))
                    ->description(fn (Invoice $record): ?string => $record->credit_used > 0 ? 'dont crédit '.Money::fcfa($record->credit_used) : null),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (InvoiceStatus $state): string => $state->label())
                    ->color(fn (InvoiceStatus $state): string => match ($state) {
                        InvoiceStatus::Paid => 'success',
                        InvoiceStatus::Cancelled => 'gray',
                        InvoiceStatus::Unpaid => 'warning',
                    }),
                TextColumn::make('paid_at')->label('Payée le')->dateTime('d/m/Y H:i'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')
                    ->options(collect(InvoiceStatus::cases())->mapWithKeys(fn (InvoiceStatus $s): array => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('cancel')->label('Annuler')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Invoice $record): bool => $record->status === InvoiceStatus::Unpaid && self::user()->can('update', $record))
                    ->action(fn (Invoice $record) => $record->forceFill(['status' => InvoiceStatus::Cancelled])->save()),
            ]);
    }

    /** @return Builder<Invoice> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Invoice::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ListInvoices::route('/')];
    }
}
