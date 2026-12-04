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
            ->subject('Paiement reçu — facture '.$invoice->number)
            ->greeting('Bonjour,')
            ->line('Nous avons bien reçu votre paiement de '.Money::fcfa($this->payment->amount).' pour la facture '.$invoice->number.'.')
            ->action('Voir la facture et le reçu', route('client.invoices.show', $invoice))
            ->salutation('Merci de votre confiance.');
    }
}
