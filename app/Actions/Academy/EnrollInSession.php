<?php

namespace App\Actions\Academy;

use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceKind;
use App\Enums\InvoiceStatus;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CDC 9.3: a person or an organisation books seats in a session. A paid session issues an invoice
 * (the seat is held until the session starts and confirmed by the payment); a free one is confirmed at once.
 */
class EnrollInSession
{
    public function __construct(private readonly ConfirmEnrollment $confirm) {}

    public function __invoke(User $user, CourseSession $session, int $seats = 1, ?string $organization = null): Enrollment
    {
        $enrollment = DB::transaction(function () use ($user, $session, $seats, $organization): Enrollment {
            /** @var CourseSession $locked */
            $locked = CourseSession::query()->with('course')->lockForUpdate()->findOrFail($session->id);

            $existing = Enrollment::query()->where('course_session_id', $locked->id)->where('user_id', $user->id)->first();
            if ($existing !== null && $existing->status !== EnrollmentStatus::Cancelled) {
                return $existing; // already booked: back to the same seat and invoice
            }
            if (! $locked->isOpen()) {
                throw ValidationException::withMessages(['seats' => __('academy.session_closed')]);
            }
            $left = $locked->seatsLeft();
            if ($left !== null && $seats > $left) {
                throw ValidationException::withMessages(['seats' => trans_choice('academy.seats_left', $left, ['count' => $left])]);
            }

            $amount = (int) $locked->seatPrice() * $seats;
            $invoice = $amount > 0 ? Invoice::query()->create([
                'number' => DocumentNumber::next('invoices', 'FAC'),
                'entity_id' => $locked->course->entity_id,
                'user_id' => $user->id,
                'kind' => InvoiceKind::Full,
                'amount' => $amount,
                'status' => InvoiceStatus::Unpaid,
                'due_at' => $locked->starts_at->toDateString(),
            ]) : null;

            $data = ['seats' => $seats, 'organization' => $organization, 'status' => EnrollmentStatus::Pending, 'invoice_id' => $invoice?->id, 'confirmed_at' => null];

            return $existing !== null
                ? tap($existing)->update($data)
                : Enrollment::query()->create(['course_session_id' => $locked->id, 'user_id' => $user->id, ...$data]);
        });

        if ($enrollment->invoice_id === null && $enrollment->status === EnrollmentStatus::Pending) {
            ($this->confirm)($enrollment);
        }

        return $enrollment->refresh();
    }
}
