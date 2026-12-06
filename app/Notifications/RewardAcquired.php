<?php

namespace App\Notifications;

use App\Models\RewardGrant;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A referral reward is now credit in the wallet (CDC 11.2). */
class RewardAcquired extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly RewardGrant $grant) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = Money::fcfa($this->grant->amount);
        $mail = (new MailMessage)
            ->subject(__('emails.reward_subject', ['amount' => $amount]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.reward_line', ['amount' => $amount]));

        if ($this->grant->expires_at !== null) {
            $mail->line(__('emails.reward_expires', ['date' => $this->grant->expires_at->translatedFormat('j F Y')]));
        }

        return $mail->action(__('emails.reward_action'), route('client.referrals'))
            ->salutation(__('emails.payment_salutation'));
    }
}
