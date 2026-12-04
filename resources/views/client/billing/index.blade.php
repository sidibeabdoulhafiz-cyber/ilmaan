@php use App\Support\Money; @endphp
<x-layouts.client title="Paiements" active="/espace/factures">
    <h1 class="rise text-3xl font-bold tracking-tight">Devis et factures</h1>

    <section class="card rise rise-1" aria-labelledby="invoices-title">
        <h2 id="invoices-title" class="text-lg font-semibold">Factures</h2>
        <div class="mt-3">
            @forelse ($invoices as $invoice)
                <a href="{{ route('client.invoices.show', $invoice) }}" class="list-row">
                    <span><span class="block font-semibold">{{ $invoice->number }}</span><span class="text-sm text-muted">{{ $invoice->kind->label() }}</span></span>
                    <span class="grid justify-items-end gap-1"><span class="font-semibold tabular-nums">{{ Money::fcfa($invoice->amount) }}</span><x-ui.status :status="$invoice->status" /></span>
                </a>
            @empty
                <p class="empty-state">Aucune facture pour le moment. Elles apparaîtront ici après l’acceptation d’un devis.</p>
            @endforelse
        </div>
    </section>

    <section class="card rise rise-2" aria-labelledby="quotes-title">
        <h2 id="quotes-title" class="text-lg font-semibold">Devis</h2>
        <div class="mt-3">
            @forelse ($quotes as $quote)
                <a href="{{ route('client.quotes.show', $quote) }}" class="list-row">
                    <span class="font-semibold">{{ $quote->number }}</span>
                    <span class="grid justify-items-end gap-1"><span class="font-semibold tabular-nums">{{ Money::fcfa($quote->total) }}</span><x-ui.status :status="$quote->status" /></span>
                </a>
            @empty
                <p class="empty-state">Aucun devis pour le moment.</p>
            @endforelse
        </div>
    </section>
</x-layouts.client>
