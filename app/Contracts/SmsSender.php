<?php

namespace App\Contracts;

/** CDC 6, 13: SMS goes through an adapter; the provider changes by configuration (none chosen yet, Q11). */
interface SmsSender
{
    /**
     * Sends one text message.
     *
     * @param  string  $to  +225 followed by 10 digits
     *
     * @throws \RuntimeException when the provider refuses the message
     */
    public function send(string $to, string $text, ?string $senderName = null): void;
}
