<?php

namespace App\Filament\Resources\Bookings;

use App\Actions\Sawa\ConfirmBooking;
use App\Actions\Sawa\QuoteBooking;
use App\Enums\BookingStatus;
use App\Filament\Concerns\FrenchLabels;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingDeclined;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** CDC 9.4: booking requests, answered by an event quote; the paid deposit confirms them. */
class BookingResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Sawa';

    protected static ?string $modelLabel = 'réservation';

    protected static ?string $navigationLabel = 'Réservations';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()->where('status', BookingStatus::Requested)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_at')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('space', 'client', 'quote'))
            ->columns([
                TextColumn::make('number')->label('N°')->searchable(),
                TextColumn::make('space.name')->label('Espace')->weight('bold')
                    ->description(fn (Booking $record): string => $record->when()),
                TextColumn::make('client.name')->label('Client')->searchable()
                    ->description(fn (Booking $record): string => $record->client->phone ?? $record->client->email),
                TextColumn::make('guests')->label('Personnes')->placeholder('—')
                    ->description(fn (Booking $record): ?string => $record->event_type),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (BookingStatus $state): string => $state->label())->color(fn (BookingStatus $state): string => $state->color())
                    ->description(fn (Booking $record): ?string => $record->status->isOpen() && ! $record->isFree() ? 'Dates déjà prises' : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(BookingStatus::options())->default(BookingStatus::Requested->value),
            ])
            ->recordActions([
                Action::make('details')->label('Message')->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('gray')
                    ->visible(fn (Booking $record): bool => filled($record->message))
                    ->modalHeading(fn (Booking $record): string => 'Message de '.$record->client->name)
                    ->modalContent(fn (Booking $record): HtmlString => new HtmlString(nl2br(e((string) $record->message))))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Fermer'),
                Action::make('quote')->label(fn (Booking $record): string => $record->quote_id ? 'Voir le devis' : 'Préparer le devis')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Booking $record): bool => ($record->status->isOpen() || $record->quote_id !== null) && self::user()->can('update', $record) && self::user()->can('quotes.update'))
                    ->action(function (Booking $record, QuoteBooking $quote) {
                        $created = $quote($record);

                        return redirect(QuoteResource::getUrl('edit', ['record' => $created]));
                    }),
                Action::make('confirm')->label('Confirmer sans acompte')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (Booking $record): bool => $record->status->isOpen() && self::user()->can('update', $record))
                    ->requiresConfirmation()
                    ->modalDescription('À utiliser si l’acompte a été réglé hors du site. Les dates sont bloquées et le client est prévenu.')
                    ->action(function (Booking $record, ConfirmBooking $confirm): void {
                        $confirm($record);
                        Notification::make()->success()->title('Réservation confirmée.')->send();
                    }),
                Action::make('decline')->label('Refuser')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (Booking $record): bool => $record->status->isOpen() && self::user()->can('update', $record))
                    ->schema([Textarea::make('reason')->label('Motif envoyé au client')->rows(3)->maxLength(500)])
                    ->action(function (Booking $record, array $data): void {
                        $record->forceFill(['status' => BookingStatus::Declined, 'decline_reason' => $data['reason'] ?? null])->save();
                        $record->client->notify(new BookingDeclined($record));
                        Notification::make()->success()->title('Demande refusée, le client est prévenu.')->send();
                    }),
                Action::make('cancel')->label('Annuler')->icon(Heroicon::OutlinedNoSymbol)->color('gray')
                    ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Confirmed && self::user()->can('update', $record))
                    ->requiresConfirmation()
                    ->modalDescription('Les dates redeviennent libres. Un éventuel remboursement se fait à part.')
                    ->action(fn (Booking $record) => $record->forceFill(['status' => BookingStatus::Cancelled])->save()),
            ]);
    }

    /** @return Builder<Booking> */
    public static function getEloquentQuery(): Builder
    {
        $ids = self::user()->accessibleEntityIds();

        return Booking::query()->when($ids !== null, fn (Builder $q) => $q->whereIn('entity_id', $ids));
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::guard('staff')->user();
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
