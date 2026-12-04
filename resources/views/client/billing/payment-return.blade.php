@php use App\Enums\PaymentStatus; use App\Support\Money; @endphp
<x-layouts.client title="Paiement" active="/espace/factures">
    @if ($payment->status === PaymentStatus::Pending)
        <x-slot:head><meta http-equiv="refresh" content="6"></x-slot:head>
    @endif
    <section class="card text-center" role="status" aria-live="polite">
        @switch($payment->status)
            @case(PaymentStatus::Success)
                <h1 class="text-2xl font-bold">Paiement confirmé</h1>
                <p class="mt-2">{{ Money::fcfa($payment->amount) }} reçus pour la facture {{ $payment->invoice->number }}. Merci !</p>
                @break
            @case(PaymentStatus::Pending)
                <h1 class="text-2xl font-bold">Paiement en cours de vérification</h1>
                <p class="mt-2 text-muted">Validez la demande sur votre téléphone si besoin. Cette page se met à jour toute seule.</p>
                @break
            @default
                <h1 class="text-2xl font-bold">Paiement non abouti</h1>
                <p class="mt-2 text-muted">Aucun montant n’a été validé. Vous pouvez réessayer.</p>
        @endswitch
        <a href="{{ route('client.invoices.show', $payment->invoice) }}" class="btn btn-primary mt-4">Retour à la facture</a>
    </section>
</x-layouts.client>
