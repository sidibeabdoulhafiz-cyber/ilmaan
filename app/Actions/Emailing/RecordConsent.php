<?php

namespace App\Actions\Emailing;

use App\Models\Consent;
use App\Models\User;

/** CDC 13: changes a contact's consent and writes it to the consent log. */
class RecordConsent
{
    public function __invoke(User $user, bool $granted, string $source, ?string $ip = null, string $channel = 'email'): void
    {
        if ($channel === 'email') {
            if ($user->email_consent === $granted && Consent::query()->where('user_id', $user->id)->where('channel', 'email')->exists()) {
                return;
            }
            $user->forceFill(['email_consent' => $granted])->save();
        }

        Consent::query()->create(['user_id' => $user->id, 'channel' => $channel, 'granted' => $granted, 'source' => $source, 'ip' => $ip]);
    }
}
