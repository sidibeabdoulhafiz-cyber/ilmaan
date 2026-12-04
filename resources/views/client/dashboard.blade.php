<x-layouts.client>
    <h1 class="text-2xl font-bold">{{ __('auth_ui.hello', ['name' => $user->name]) }}</h1>
    <section class="card" aria-labelledby="next-action">
        <h2 id="next-action" class="font-semibold">{{ $settings->get('client.next_action_title', 'Votre prochaine action') }}</h2>
        @if ($nextInvoice)
            <p class="mt-2">Facture {{ $nextInvoice->number }} : {{ \App\Support\Money::fcfa($nextInvoice->amount) }} à régler.</p>
            <a href="{{ route('client.invoices.show', $nextInvoice) }}" class="btn btn-primary mt-3">Voir et payer</a>
        @elseif ($draftBrief)
            <p class="mt-2">Votre brief « {{ $draftBrief->template->name }} » est en cours.</p>
            <a href="{{ route('client.briefs.show', $draftBrief) }}" class="btn btn-primary mt-3">Reprendre mon brief</a>
        @elseif ($nextQuote)
            <p class="mt-2">Devis {{ $nextQuote->number }} en attente de votre réponse.</p>
            <a href="{{ route('client.quotes.show', $nextQuote) }}" class="btn btn-primary mt-3">Voir le devis</a>
        @else
            <p class="mt-2 text-muted">{{ $settings->get('client.empty_text', 'Aucune action en attente pour le moment.') }}</p>
        @endif
    </section>
</x-layouts.client>
