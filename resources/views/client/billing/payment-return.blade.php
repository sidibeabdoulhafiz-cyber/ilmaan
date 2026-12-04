@php use App\Enums\PaymentStatus; use App\Support\Money; @endphp
<x-layouts.client title="Paiement" active="/espace/factures">
    @if ($payment->status === PaymentStatus::Pending)
        <x-slot:head><meta http-equiv="refresh" content="6"></x-slot:head>
    @endif
    @php
        [$tone, $icon] = match ($payment->status) {
            PaymentStatus::Success => ['bg-success-soft text-success', 'check'],
            PaymentStatus::Pending => ['bg-warning-soft text-warning', 'clock'],
            default => ['bg-danger-soft text-danger', 'alert'],
        };
    @endphp
    <section class="card rise grid justify-items-center gap-3 py-10 text-center sm:py-14" role="status" aria-live="polite">
        <span class="grid size-14 place-items-center rounded-full {{ $tone }}">
            @if ($payment->status === PaymentStatus::Pending)<span class="spinner size-6"></span>@else<x-ui.icon :name="$icon" class="size-7" />@endif
        </span>
        @switch($payment->status)
            @case(PaymentStatus::Success)
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Paiement confirmé</h1>
                <p class="max-w-md text-muted"><strong class="font-semibold text-ink tabular-nums">{{ Money::fcfa($payment->amount) }}</strong> reçus pour la facture {{ $payment->invoice->number }}. Merci !</p>
                @break
            @case(PaymentStatus::Pending)
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Paiement en cours de vérification</h1>
                <p class="max-w-md text-muted">Validez la demande sur votre téléphone si besoin. Cette page se met à jour toute seule.</p>
                @break
            @default
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Paiement non abouti</h1>
                <p class="max-w-md text-muted">Aucun montant n’a été validé. Vous pouvez réessayer.</p>
        @endswitch
        <a href="{{ route('client.invoices.show', $payment->invoice) }}" class="btn btn-primary mt-3">Retour à la facture</a>
    </section>
</x-layouts.client>
