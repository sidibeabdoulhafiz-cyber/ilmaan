<?php

namespace App\Notifications;

use App\Models\Quote;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The client is told their quote is ready, with its total and how long it stays valid. */
class QuoteSent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Quote $quote) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('emails.quote_subject', ['number' => $this->quote->number, 'entity' => $this->quote->entity->name]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.quote_line', ['number' => $this->quote->number, 'amount' => Money::fcfa($this->quote->total)]));
        if ($this->quote->valid_until !== null) {
            $message->line(__('emails.quote_valid_until', ['date' => $this->quote->valid_until->format('d/m/Y')]));
        }

        return $message->action(__('emails.quote_action'), route('client.quotes.show', $this->quote))
            ->salutation(__('emails.payment_salutation'));
    }
}
