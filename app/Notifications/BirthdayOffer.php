<?php

namespace App\Notifications;

use App\Models\Coupon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** CDC 11.4: the birthday offer, a personal code. */
class BirthdayOffer extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Coupon $coupon) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.birthday_subject'))
            ->greeting(__('emails.birthday_greeting'))
            ->line(__('emails.birthday_line', ['percent' => $this->coupon->value, 'code' => $this->coupon->code]))
            ->line(__('emails.birthday_until', ['date' => $this->coupon->ends_at?->translatedFormat('j F Y')]))
            ->action(__('emails.birthday_action'), route('client.dashboard'))
            ->salutation(__('emails.payment_salutation'));
    }
}
