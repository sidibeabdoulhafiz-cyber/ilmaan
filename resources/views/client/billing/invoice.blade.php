@php use App\Support\Money; @endphp
<x-layouts.client :title="'Facture '.$invoice->number" active="/espace/factures">
    <a href="{{ route('client.billing') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />Devis et factures</a>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">{{ $invoice->kind->label() }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Facture {{ $invoice->number }}</h1>
        </div>
        <x-ui.status :status="$invoice->status" />
    </header>

    <section class="card">
        <p class="text-sm text-muted">Montant</p>
        <p class="text-4xl font-bold tracking-tight tabular-nums">{{ Money::fcfa($invoice->amount) }}</p>
        <dl class="mt-6 grid gap-0 text-sm">
            @if ($invoice->quote)<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">Devis</dt><dd><a class="link" href="{{ route('client.quotes.show', $invoice->quote) }}">{{ $invoice->quote->number }}</a></dd></div>@endif
            @if ($invoice->due_at && ! $invoice->isPaid())<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">À régler avant le</dt><dd class="font-medium">{{ $invoice->due_at->format('d/m/Y') }}</dd></div>@endif
            @if ($invoice->paid_at)<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">Payée le</dt><dd class="font-medium">{{ $invoice->paid_at->format('d/m/Y') }}</dd></div>@endif
        </dl>
    </section>

    @can('pay', $invoice)
        <form method="POST" action="{{ route('client.invoices.pay', $invoice) }}" class="card grid gap-4 border-ink" data-busy>
            @csrf
            <p class="text-muted">Frais inclus. Vous serez redirigé vers la page de paiement sécurisée (mobile money ou carte).</p>
            <button class="btn btn-primary btn-lg w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>Payer {{ Money::fcfa($invoice->amount) }}<x-ui.icon name="arrow" class="nudge" /></button>
            <p class="text-sm text-muted">En payant, vous acceptez nos <a href="{{ \App\Models\LegalPage::urlFor(\App\Enums\LegalPageKey::TermsOfSale) }}" class="link" target="_blank" rel="noopener">conditions de vente</a>.</p>
        </form>
    @endcan

    @if ($invoice->isPaid())
        <a href="{{ route('client.invoices.receipt', $invoice) }}" class="btn btn-outline justify-self-start"><x-ui.icon name="download" />Télécharger le reçu (PDF)</a>
    @endif

    @if ($invoice->payments->isNotEmpty())
        <section class="card" aria-labelledby="payments-title">
            <h2 id="payments-title" class="text-lg font-semibold">Tentatives de paiement</h2>
            <div class="mt-3">
                @foreach ($invoice->payments->sortByDesc('id') as $payment)
                    <div class="list-row hover:bg-transparent"><span class="text-sm tabular-nums">{{ $payment->created_at?->format('d/m/Y H:i') }}</span><x-ui.status :status="$payment->status" /></div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.client>
