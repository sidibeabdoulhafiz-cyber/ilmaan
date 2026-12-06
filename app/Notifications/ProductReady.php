<?php

namespace App\Notifications;

use App\Models\ProductLicense;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The product is available in the client space, with its access code. */
class ProductReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ProductLicense $license) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('emails.product_subject', ['product' => $this->license->product->title]))
            ->greeting(__('emails.greeting'))
            ->line(__('emails.product_line', ['product' => $this->license->product->title]))
            ->line(__('emails.product_code', ['code' => $this->license->code]))
            ->action(__('emails.product_action'), route('client.products'))
            ->salutation(__('emails.payment_salutation'));
    }
}
