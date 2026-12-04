@php use App\Support\Money; @endphp
<x-layouts.client :title="'Devis '.$quote->number" active="/espace/factures">
    <a href="{{ route('client.billing') }}" class="tap text-primary">← Devis et factures</a>
    <h1 class="text-2xl font-bold">Devis {{ $quote->number }}</h1>
    <p class="text-muted">{{ $quote->status->label() }}@if ($quote->valid_until) · valable jusqu’au {{ $quote->valid_until->format('d/m/Y') }}@endif</p>

    <section class="card overflow-x-auto">
        <table class="w-full text-left">
            <caption class="sr-only">Lignes du devis</caption>
            <thead><tr><th scope="col">Prestation</th><th scope="col" class="text-right">Qté</th><th scope="col" class="text-right">Montant</th></tr></thead>
            <tbody>
                @foreach ($quote->lines as $line)
                    <tr class="border-t border-black/10"><td class="py-2">{{ $line->label }}</td><td class="text-right">{{ $line->quantity }}</td><td class="text-right">{{ Money::fcfa($line->quantity * $line->unit_price) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr class="border-t-2 border-black/20 font-bold"><td colspan="2" class="py-2">Total, frais inclus</td><td class="text-right">{{ Money::fcfa($quote->total) }}</td></tr></tfoot>
        </table>
        @if ($quote->notes)<p class="mt-4 whitespace-pre-line text-muted">{{ $quote->notes }}</p>@endif
    </section>

    @can('accept', $quote)
        <form method="POST" action="{{ route('client.quotes.accept', $quote) }}" class="card">
            @csrf
            <p>En acceptant, vous recevez une facture d’acompte de {{ Money::fcfa((int) round($quote->total * $quote->deposit_percent / 100)) }} ({{ $quote->deposit_percent }} %).</p>
            <button class="btn btn-primary mt-3">Accepter le devis</button>
        </form>
    @endcan

    @foreach ($quote->invoices as $invoice)
        <a href="{{ route('client.invoices.show', $invoice) }}" class="card tap">Facture {{ $invoice->number }} · {{ $invoice->kind->label() }} · {{ $invoice->status->label() }}</a>
    @endforeach
</x-layouts.client>
