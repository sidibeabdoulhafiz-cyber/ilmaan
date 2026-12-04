@php use App\Support\Money; @endphp
<x-layouts.client :title="'Facture '.$invoice->number" active="/espace/factures">
    <a href="{{ route('client.billing') }}" class="tap text-primary">← Devis et factures</a>
    <h1 class="text-2xl font-bold">Facture {{ $invoice->number }}</h1>

    <section class="card grid gap-2">
        <p class="flex justify-between"><span>{{ $invoice->kind->label() }}</span><strong>{{ Money::fcfa($invoice->amount) }}</strong></p>
        <p class="flex justify-between"><span>Statut</span><span>{{ $invoice->status->label() }}</span></p>
        @if ($invoice->quote)<p class="flex justify-between"><span>Devis</span><a class="text-primary" href="{{ route('client.quotes.show', $invoice->quote) }}">{{ $invoice->quote->number }}</a></p>@endif
        @if ($invoice->paid_at)<p class="flex justify-between"><span>Payée le</span><span>{{ $invoice->paid_at->format('d/m/Y') }}</span></p>@endif
    </section>

    @can('pay', $invoice)
        <form method="POST" action="{{ route('client.invoices.pay', $invoice) }}" class="card">
            @csrf
            <p>Montant à régler : <strong>{{ Money::fcfa($invoice->amount) }}</strong>, frais inclus. Vous serez redirigé vers la page de paiement sécurisée (mobile money ou carte).</p>
            <button class="btn btn-primary mt-3 w-full sm:w-auto">Payer {{ Money::fcfa($invoice->amount) }}</button>
        </form>
    @endcan

    @if ($invoice->isPaid())
        <a href="{{ route('client.invoices.receipt', $invoice) }}" class="btn btn-accent">Télécharger le reçu (PDF)</a>
    @endif

    @if ($invoice->payments->isNotEmpty())
        <section class="card" aria-labelledby="payments-title">
            <h2 id="payments-title" class="font-semibold">Tentatives de paiement</h2>
            @foreach ($invoice->payments->sortByDesc('id') as $payment)
                <p class="mt-2 flex justify-between border-t border-black/10 pt-2"><span>{{ $payment->created_at?->format('d/m/Y H:i') }}</span><span>{{ $payment->status->label() }}</span></p>
            @endforeach
        </section>
    @endif
</x-layouts.client>
