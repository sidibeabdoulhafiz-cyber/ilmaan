<?php

namespace App\Http\Controllers\Client;

use App\Actions\Billing\ConfirmPayment;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\GatewayException;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Return page after the hosted checkout: the status shown is always the one verified with the provider. */
class PaymentReturnController extends Controller
{
    public function __invoke(Payment $payment, ConfirmPayment $confirm): View
    {
        Gate::authorize('view', $payment);
        abort_unless($payment->invoice->user_id === auth()->id(), 403);

        try {
            $payment = $confirm($payment);
        } catch (GatewayException) {
            // Provider unreachable: the page stays "en cours de vérification" and the webhook or the scheduler will finish.
        }

        return view('client.billing.payment-return', ['payment' => $payment->load('invoice')]);
    }
}
