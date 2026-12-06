<?php

namespace App\Notifications;

use App\Models\PaymentProof;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 12, plan B: the client learns why their transfer was not accepted, and can send another proof. */
class PaymentProofRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly PaymentProof $proof) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->proof->invoice;

        return (new MailMessage)
            ->subject(__('emails.proof_rejected_subject', ['number' => $invoice->number]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.proof_rejected_line', ['reason' => (string) $this->proof->rejection_reason]))
            ->action(__('emails.proof_rejected_action'), route('client.invoices.show', $invoice));
    }
}
