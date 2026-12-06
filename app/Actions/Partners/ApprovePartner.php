<?php

namespace App\Actions\Partners;

use App\Enums\PartnerStatus;
use App\Models\PartnerProfile;
use App\Models\ReferralCode;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PartnerApproved;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The administrator opens the partner space (CDC 11.3): "partner" role, and a dedicated code if one is chosen
 * (for example the school's name). Links already shared with the old code stop working.
 */
class ApprovePartner
{
    public function __invoke(PartnerProfile $profile, User $by, ?string $code = null): PartnerProfile
    {
        $profile->loadMissing('user');
        $code = ReferralCode::normalize($code);
        if ($code !== '' && (strlen($code) < 3 || strlen($code) > 20)) {
            throw ValidationException::withMessages(['code' => 'Le code doit compter de 3 à 20 lettres ou chiffres.']);
        }
        if ($code !== '' && ReferralCode::query()->where('code', $code)->where('user_id', '!=', $profile->user_id)->exists()) {
            throw ValidationException::withMessages(['code' => 'Ce code est déjà pris.']);
        }

        $wasActive = $profile->isActive();
        DB::transaction(function () use ($profile, $by, $code): void {
            $referralCode = ReferralCode::forUser($profile->user);
            $referralCode->forceFill(['is_active' => true] + ($code !== '' ? ['code' => $code] : []))->save();
            $profile->forceFill(['status' => PartnerStatus::Active, 'approved_at' => $profile->approved_at ?? now(), 'approved_by' => $by->id])->save();
            if (Role::query()->where('name', 'partner')->exists()) {
                $profile->user->assignRole('partner');
            }
        });

        if (! $wasActive) {
            $profile->user->notify(new PartnerApproved($profile));
        }

        return $profile;
    }
}
