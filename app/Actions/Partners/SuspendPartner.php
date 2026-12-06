<?php

namespace App\Actions\Partners;

use App\Enums\PartnerStatus;
use App\Models\PartnerProfile;

/** Closes the partner space; the account stays a client and keeps its credit and ordinary referral link. */
class SuspendPartner
{
    public function __invoke(PartnerProfile $profile): PartnerProfile
    {
        $profile->loadMissing('user');
        $profile->forceFill(['status' => PartnerStatus::Suspended])->save();
        if ($profile->user->hasRole('partner')) {
            $profile->user->removeRole('partner');
        }

        return $profile;
    }
}
