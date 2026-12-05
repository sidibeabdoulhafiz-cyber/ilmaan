<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Payment $payment) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->payment->invoice;

        return (new MailMessage)
            ->subject(__('emails.payment_subject', ['number' => $invoice->number]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.payment_line', ['amount' => Money::fcfa($this->payment->amount), 'number' => $invoice->number]))
            ->action(__('emails.payment_action'), route('client.invoices.show', $invoice))
            ->salutation(__('emails.payment_salutation'));
    }
}
