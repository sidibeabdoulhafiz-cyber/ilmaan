<?php

namespace App\Actions\Partners;

use App\Enums\PartnerKind;
use App\Enums\PartnerStatus;
use App\Models\FormSubmission;
use App\Models\PartnerProfile;
use App\Models\User;

/** CDC 8.1 and 11.3: a partnership request creates a pending profile for the administrator (one per account). */
class RequestPartnership
{
    /** @param  array{organization: string, kind: string, website?: string|null, message?: string|null}  $details */
    public function __invoke(User $user, array $details, ?FormSubmission $submission = null): PartnerProfile
    {
        $existing = PartnerProfile::query()->where('user_id', $user->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        return PartnerProfile::query()->create([
            'user_id' => $user->id,
            'organization' => $details['organization'],
            'kind' => PartnerKind::tryFrom($details['kind']) ?? PartnerKind::Other,
            'website' => $details['website'] ?? null,
            'message' => $details['message'] ?? null,
            'status' => PartnerStatus::Pending,
            'form_submission_id' => $submission?->id,
        ]);
    }
}
