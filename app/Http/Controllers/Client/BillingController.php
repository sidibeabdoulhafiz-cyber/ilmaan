<?php

namespace App\Http\Controllers\Client;

use App\Actions\Billing\AcceptQuote;
use App\Actions\Billing\ApplyCoupon;
use App\Actions\Billing\StartPayment;
use App\Actions\Billing\SubmitPaymentProof;
use App\Actions\Credit\ApplyCredit;
use App\Enums\MobileMoneyOperator;
use App\Enums\ProofStatus;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RememberPromoCode;
use App\Models\CreditLedgerEntry;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use App\Support\ManualPaymentSettings;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('client.billing.index', [
            'invoices' => Invoice::query()->whereBelongsTo($user, 'client')->latest('id')->get(),
            'quotes' => Quote::query()->whereBelongsTo($user, 'client')
                ->where('status', '!=', QuoteStatus::Draft->value)->latest('id')->get(),
        ]);
    }

    public function invoice(Request $request, Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        /** @var User $user */
        $user = $request->user();

        return view('client.billing.invoice', [
            'invoice' => $invoice->load('quote.lines', 'payments', 'entity'),
            'creditBalance' => CreditLedgerEntry::balanceOf($user),
            'transfer' => ManualPaymentSettings::enabled() ? ManualPaymentSettings::accounts() : [],
            'transferInstructions' => ManualPaymentSettings::instructions(),
            'pendingProof' => $invoice->proofs()->where('status', ProofStatus::Pending->value)->latest('id')->first(),
            'lastRejectedProof' => $invoice->proofs()->where('status', ProofStatus::Rejected->value)->latest('id')->first(),
        ]);
    }

    /** CDC 12, plan B: the client declares a Mobile Money transfer with its receipt; a manager checks it. */
    public function submitProof(Request $request, Invoice $invoice, SubmitPaymentProof $submit): RedirectResponse
    {
        Gate::authorize('pay', $invoice);
        $data = $request->validate([
            'operator' => ['required', Rule::enum(MobileMoneyOperator::class)],
            'reference' => ['required', 'string', 'min:4', 'max:60', 'regex:/^[A-Za-z0-9 .\-]+$/'],
            'screenshot' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $submit($invoice, $user, MobileMoneyOperator::from($data['operator']), $data['reference'], $data['screenshot']);

        return redirect()->route('client.invoices.show', $invoice)->with('status', __('client.proof_sent'));
    }

    /** CDC 11.2: the wallet pays what it can; the rest is paid online. */
    public function useCredit(Request $request, Invoice $invoice, ApplyCredit $apply): RedirectResponse
    {
        Gate::authorize('pay', $invoice);

        /** @var User $user */
        $user = $request->user();
        $amount = $apply($invoice, $user);

        return redirect()->route('client.invoices.show', $invoice)
            ->with('status', __($invoice->isPaid() ? 'client.credit_paid' : 'client.credit_used', ['amount' => Money::fcfa($amount)]));
    }

    public function pay(Invoice $invoice, StartPayment $start): RedirectResponse
    {
        Gate::authorize('pay', $invoice);

        $payment = $start($invoice);

        return redirect()->away((string) $payment->checkout_url);
    }

    public function receipt(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);
        abort_unless($invoice->isPaid(), 404);

        $invoice->load('client', 'entity', 'quote.lines', 'payments');

        return Pdf::loadView('pdf.receipt', ['invoice' => $invoice])
            ->download('recu-'.$invoice->number.'.pdf');
    }

    public function quote(Request $request, Quote $quote, ApplyCoupon $apply): View
    {
        Gate::authorize('view', $quote);

        // A code kept from a ?promo= link is added to the first quote it fits.
        $remembered = $request->session()->get(RememberPromoCode::SESSION_KEY);
        if (is_string($remembered) && $quote->coupon_id === null && Gate::allows('accept', $quote)) {
            try {
                $apply($quote, $remembered);
                $request->session()->forget(RememberPromoCode::SESSION_KEY);
                $request->session()->now('status', __('client.coupon_applied', ['code' => $remembered]));
            } catch (ValidationException) {
                // The code does not fit this quote: it stays kept for another one, nothing to show.
            }
        }

        return view('client.billing.quote', ['quote' => $quote->load('lines', 'invoices', 'entity', 'coupon')]);
    }

    public function applyCoupon(Request $request, Quote $quote, ApplyCoupon $apply): RedirectResponse
    {
        Gate::authorize('accept', $quote);
        $request->validate(['code' => ['required', 'string', 'max:30']]);
        $apply($quote, $request->string('code')->toString());

        return redirect()->route('client.quotes.show', $quote)->with('status', __('client.coupon_applied', ['code' => $quote->coupon?->code]));
    }

    public function removeCoupon(Quote $quote): RedirectResponse
    {
        Gate::authorize('accept', $quote);
        $quote->removeCoupon();

        return redirect()->route('client.quotes.show', $quote)->with('status', __('client.coupon_removed'));
    }

    public function accept(Quote $quote, AcceptQuote $accept): RedirectResponse
    {
        Gate::authorize('accept', $quote);

        $invoice = $accept($quote);

        return redirect()->route('client.invoices.show', $invoice)->with('status', __('client.quote_accepted'));
    }
}
