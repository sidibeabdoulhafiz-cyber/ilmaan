<?php

namespace App\Notifications;

use App\Models\PaymentProof;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 12, plan B: a transfer to check, for the people in charge of payments. */
class PaymentProofSubmitted extends Notification implements ShouldQueue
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
            ->subject(__('emails.proof_subject', ['number' => $invoice->number]))
            ->line(__('emails.proof_line', ['amount' => Money::fcfa($this->proof->amount), 'operator' => $this->proof->operator->label(), 'reference' => $this->proof->reference]))
            ->line(__('emails.proof_check'))
            ->action(__('emails.proof_action'), url('/admin/payment-proofs'));
    }
}
