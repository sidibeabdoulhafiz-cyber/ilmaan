<?php

namespace App\Notifications\Channels;

use App\Contracts\SmsSender;
use App\Models\User;
use App\Support\SmsSettings;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Throwable;

/** CDC 13: the SMS copy of a notification, only when the option is on and the client accepted SMS. */
class SmsChannel
{
    public function __construct(private readonly SmsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! self::wants($notifiable) || ! method_exists($notification, 'toSms') || ! $notifiable instanceof User) {
            return;
        }

        try {
            $this->sender->send((string) $notifiable->phone, Str::limit((string) $notification->toSms($notifiable), 300), SmsSettings::senderName());
        } catch (Throwable $e) {
            report($e); // the email copy has gone already
        }
    }

    public static function wants(object $notifiable): bool
    {
        return $notifiable instanceof User && SmsSettings::enabled() && $notifiable->sms_consent && filled($notifiable->phone);
    }
}
