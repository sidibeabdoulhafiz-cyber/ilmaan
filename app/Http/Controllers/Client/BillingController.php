<?php

namespace App\Http\Controllers\Client;

use App\Actions\Billing\AcceptQuote;
use App\Actions\Billing\StartPayment;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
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

    public function invoice(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        return view('client.billing.invoice', [
            'invoice' => $invoice->load('quote.lines', 'payments', 'entity'),
        ]);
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

    public function quote(Quote $quote): View
    {
        Gate::authorize('view', $quote);

        return view('client.billing.quote', ['quote' => $quote->load('lines', 'invoices', 'entity')]);
    }

    public function accept(Quote $quote, AcceptQuote $accept): RedirectResponse
    {
        Gate::authorize('accept', $quote);

        $invoice = $accept($quote);

        return redirect()->route('client.invoices.show', $invoice)->with('status', 'Devis accepté. Vous pouvez régler l’acompte.');
    }
}
