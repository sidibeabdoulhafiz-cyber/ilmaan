<?php

namespace App\Actions\Billing;

use App\Enums\MobileMoneyOperator;
use App\Enums\ProofStatus;
use App\Models\Invoice;
use App\Models\PaymentProof;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PaymentProofSubmitted;
use App\Support\ManualPaymentSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * CDC 12, plan B: records a Mobile Money transfer declared by the client and alerts the people who check payments.
 * Nothing is marked paid here: a manager approves after checking the transfer on the account.
 */
class SubmitPaymentProof
{
    public function __invoke(Invoice $invoice, User $client, MobileMoneyOperator $operator, string $reference, UploadedFile $screenshot): PaymentProof
    {
        if (! ManualPaymentSettings::enabled() || ! $invoice->status->isPayable()) {
            throw ValidationException::withMessages(['reference' => __('client.proof_unavailable')]);
        }
        if ($invoice->proofs()->where('status', ProofStatus::Pending->value)->exists()) {
            throw ValidationException::withMessages(['reference' => __('client.proof_already_pending')]);
        }

        $reference = PaymentProof::normalizeReference($reference);
        if (PaymentProof::query()->where('operator', $operator->value)->where('reference', $reference)->where('status', '!=', ProofStatus::Rejected->value)->exists()) {
            throw ValidationException::withMessages(['reference' => __('client.proof_reference_used')]);
        }

        $proof = PaymentProof::query()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $client->id,
            'operator' => $operator,
            'reference' => $reference,
            'amount' => $invoice->amountDue(),
            'screenshot_path' => $screenshot->store('payment-proofs', 'local'),
        ]);

        Notification::send(
            User::permission('payments.update')->get()->merge(User::role(Role::ADMIN)->get())->unique('id'),
            new PaymentProofSubmitted($proof),
        );

        return $proof;
    }
}
