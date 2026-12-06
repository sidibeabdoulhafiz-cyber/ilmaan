<?php

namespace App\Actions\Emailing;

use App\Models\Consent;
use App\Models\User;

/** CDC 13: changes a contact's consent and writes it to the consent log. */
class RecordConsent
{
    public function __invoke(User $user, bool $granted, string $source, ?string $ip = null, string $channel = 'email'): void
    {
        // Email and SMS keep the current answer on the account; push lives on each device's subscription.
        $column = ['email' => 'email_consent', 'sms' => 'sms_consent'][$channel] ?? null;
        if ($column !== null) {
            if ($user->{$column} === $granted && Consent::query()->where('user_id', $user->id)->where('channel', $channel)->exists()) {
                return;
            }
            $user->forceFill([$column => $granted])->save();
        }

        Consent::query()->create(['user_id' => $user->id, 'channel' => $channel, 'granted' => $granted, 'source' => $source, 'ip' => $ip]);
    }
}
