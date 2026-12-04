@php use App\Support\Money; @endphp
<x-layouts.client title="Paiements" active="/espace/factures">
    <h1 class="text-2xl font-bold">Devis et factures</h1>

    <section class="card" aria-labelledby="invoices-title">
        <h2 id="invoices-title" class="font-semibold">Factures</h2>
        @forelse ($invoices as $invoice)
            <a href="{{ route('client.invoices.show', $invoice) }}" class="tap mt-3 flex items-center justify-between gap-3 border-t border-black/10 pt-3">
                <span><span class="font-semibold">{{ $invoice->number }}</span> · {{ $invoice->kind->label() }}</span>
                <span class="text-right">{{ Money::fcfa($invoice->amount) }}<br><span class="text-sm text-muted">{{ $invoice->status->label() }}</span></span>
            </a>
        @empty
            <p class="mt-2 text-muted">Aucune facture pour le moment.</p>
        @endforelse
    </section>

    <section class="card" aria-labelledby="quotes-title">
        <h2 id="quotes-title" class="font-semibold">Devis</h2>
        @forelse ($quotes as $quote)
            <a href="{{ route('client.quotes.show', $quote) }}" class="tap mt-3 flex items-center justify-between gap-3 border-t border-black/10 pt-3">
                <span class="font-semibold">{{ $quote->number }}</span>
                <span class="text-right">{{ Money::fcfa($quote->total) }}<br><span class="text-sm text-muted">{{ $quote->status->label() }}</span></span>
            </a>
        @empty
            <p class="mt-2 text-muted">Aucun devis pour le moment.</p>
        @endforelse
    </section>
</x-layouts.client>
