<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/**
 * Until a provider is chosen (Q11), messages are written to the log; the number is masked.
 * TODO(owner): add the provider's adapter once chosen, selected by SMS_DRIVER.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $text, ?string $senderName = null): void
    {
        Log::info('SMS (not sent: no provider)', ['to' => substr($to, 0, 6).'…'.substr($to, -2), 'sender' => $senderName, 'length' => mb_strlen($text)]);
    }
}
