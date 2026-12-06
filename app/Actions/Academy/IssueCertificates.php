<?php

namespace App\Actions\Academy;

use App\Enums\EnrollmentStatus;
use App\Models\Certificate;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Notifications\CertificateIssued;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** CDC 9.3: a certificate for each confirmed participant marked present, once the session is over. */
class IssueCertificates
{
    /** @return int certificates issued now */
    public function __invoke(CourseSession $session): int
    {
        if ($session->ends_at->isFuture()) {
            return 0;
        }

        $enrollments = $session->enrollments()->where('status', EnrollmentStatus::Confirmed->value)
            ->whereNotNull('attended_at')->whereDoesntHave('certificate')->with('participant')->get();

        foreach ($enrollments as $enrollment) {
            /** @var Enrollment $enrollment */
            $certificate = DB::transaction(fn (): Certificate => Certificate::query()->create([
                'enrollment_id' => $enrollment->id,
                'number' => DocumentNumber::next('certificates', 'CERT'),
                'verification_code' => Str::upper(Str::random(12)),
                'issued_at' => now(),
            ]));
            $enrollment->participant->notify(new CertificateIssued($certificate));
        }

        return $enrollments->count();
    }
}
