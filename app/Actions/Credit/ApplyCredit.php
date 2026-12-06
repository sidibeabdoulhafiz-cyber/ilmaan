<?php

namespace App\Actions\Credit;

use App\Enums\CreditReason;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RewardGrantStatus;
use App\Events\InvoicePaid;
use App\Models\CreditLedgerEntry;
use App\Models\Invoice;
use App\Models\RewardGrant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CDC 11.2: the client's credit pays part of an invoice, up to what is still due. Rewards are spent
 * soonest-expiring first ("utilisée" once empty). Credit covering the whole invoice settles it at once.
 */
class ApplyCredit
{
    public function __construct(private readonly RecordCredit $record) {}

    public function __invoke(Invoice $invoice, User $client): int
    {
        $result = DB::transaction(function () use ($invoice, $client): array {
            /** @var Invoice $locked */
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if (! $locked->status->isPayable() || $locked->user_id !== $client->id) {
                return ['error' => 'Cette facture n’est pas à payer.'];
            }

            // A checkout already opened for the old amount could still be paid: wait for it to end.
            $openCheckout = $locked->payments()->where('status', PaymentStatus::Pending->value)->get()
                ->contains(fn ($payment) => $payment->isReusable());
            if ($openCheckout) {
                return ['error' => __('client.credit_checkout_open')];
            }

            $amount = min(CreditLedgerEntry::balanceOf($client), $locked->amountDue());
            if ($amount <= 0) {
                return ['error' => __('client.credit_none')];
            }

            ($this->record)($client, -$amount, CreditReason::InvoicePayment, invoice: $locked);
            $this->spendRewards($client, $amount);

            $locked->credit_used += $amount;
            if ($locked->amountDue() === 0) {
                $locked->status = InvoiceStatus::Paid;
                $locked->paid_at = now();
            }
            $locked->save();

            return ['amount' => $amount, 'paid' => $locked->isPaid()];
        });

        if (isset($result['error'])) {
            throw ValidationException::withMessages(['credit' => $result['error']]);
        }

        $invoice->refresh();
        if ($result['paid']) {
            InvoicePaid::dispatch($invoice);
        }

        return $result['amount'];
    }

    private function spendRewards(User $client, int $amount): void
    {
        $grants = RewardGrant::query()->where('user_id', $client->id)->where('status', RewardGrantStatus::Acquired->value)
            ->where('remaining', '>', 0)->orderByRaw('expires_at is null')->orderBy('expires_at')->orderBy('id')
            ->lockForUpdate()->get();

        foreach ($grants as $grant) {
            if ($amount === 0) {
                break;
            }
            $spent = min($amount, $grant->remaining);
            $grant->remaining -= $spent;
            if ($grant->remaining === 0) {
                $grant->status = RewardGrantStatus::Used;
            }
            $grant->save();
            $amount -= $spent;
        }
    }
}
