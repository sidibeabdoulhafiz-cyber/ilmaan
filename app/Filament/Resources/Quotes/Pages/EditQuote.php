<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Actions\Billing\SendQuote;
use App\Enums\QuoteStatus;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    protected function afterSave(): void
    {
        /** @var Quote $quote */
        $quote = $this->getRecord();
        $quote->recalculate();
    }

    public function getTitle(): string|Htmlable
    {
        /** @var Quote $quote */
        $quote = $this->getRecord();

        return 'Devis '.$quote->number.' — '.$quote->status->label();
    }

    protected function getHeaderActions(): array
    {
        return [
            // Sent from where it is written: the lines are saved first, then the quote goes to the client.
            Action::make('send')->label('Envoyer au client')->icon(Heroicon::OutlinedPaperAirplane)->requiresConfirmation()
                ->modalDescription('Les modifications en cours sont enregistrées, puis le client reçoit le devis dans son espace.')
                ->visible(fn (Quote $record): bool => $record->status === QuoteStatus::Draft && Auth::guard('staff')->user()?->can('update', $record) === true)
                ->action(function (SendQuote $send): void {
                    $this->save();
                    /** @var Quote $quote */
                    $quote = $this->getRecord();
                    try {
                        $send($quote->refresh());
                        Notification::make()->success()->title('Devis envoyé au client.')->send();
                        $this->redirect(QuoteResource::getUrl('index'));
                    } catch (ValidationException $e) {
                        Notification::make()->danger()->title(collect($e->errors())->flatten()->first() ?? 'Envoi impossible.')->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }
}
