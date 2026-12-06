@php use App\Support\Money; $payment = $invoice->payments->firstWhere('status', \App\Enums\PaymentStatus::Success); @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu {{ $invoice->number }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #14181f; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #ddd; text-align: left; }
        .right { text-align: right; }
        .muted { color: #555; }
        .total td { font-weight: bold; border-top: 2px solid #14181f; }
    </style>
</head>
<body>
    <h1>{{ $invoice->entity->name }} — Reçu de paiement</h1>
    <p class="muted">Facture {{ $invoice->number }} · {{ $invoice->kind->label() }} · payée le {{ $invoice->paid_at?->format('d/m/Y') }}</p>
    <p>Client : {{ $invoice->client->name }}<br>{{ $invoice->client->email }}</p>

    @if ($invoice->enrollment)
        @php $enrolledSession = $invoice->enrollment->session; @endphp
        <table>
            <thead><tr><th>Formation</th><th class="right">Participants</th><th class="right">Montant</th></tr></thead>
            <tbody><tr><td>{{ $enrolledSession->course->title }} — {{ $enrolledSession->when() }}</td><td class="right">{{ $invoice->enrollment->seats }}</td><td class="right">{{ Money::fcfa($invoice->amount) }}</td></tr></tbody>
        </table>
    @endif
    @if ($invoice->license)
        <table>
            <thead><tr><th>Produit numérique</th><th class="right">Code d’accès</th><th class="right">Montant</th></tr></thead>
            <tbody><tr><td>{{ $invoice->license->product->title }}</td><td class="right">{{ $invoice->license->code }}</td><td class="right">{{ Money::fcfa($invoice->amount) }}</td></tr></tbody>
        </table>
    @endif
    @if ($invoice->quote)
        <table>
            <thead><tr><th>Prestation (devis {{ $invoice->quote->number }})</th><th class="right">Qté</th><th class="right">Montant</th></tr></thead>
            <tbody>
                @foreach ($invoice->quote->lines as $line)
                    <tr><td>{{ $line->label }}</td><td class="right">{{ $line->quantity }}</td><td class="right">{{ Money::fcfa($line->quantity * $line->unit_price) }}</td></tr>
                @endforeach
                @if ($invoice->quote->coupon?->type === \App\Enums\CouponType::FreeService)
                    <tr><td>{{ $invoice->quote->coupon->benefit() }}</td><td class="right">1</td><td class="right">{{ Money::fcfa(0) }}</td></tr>
                @endif
                @if ($invoice->quote->discount > 0)
                    <tr><td colspan="2">Code promo {{ $invoice->quote->coupon?->code }}</td><td class="right">−{{ Money::fcfa($invoice->quote->discount) }}</td></tr>
                @endif
                <tr><td colspan="2">Total du devis</td><td class="right">{{ Money::fcfa($invoice->quote->total) }}</td></tr>
            </tbody>
        </table>
    @endif

    <table>
        @if ($invoice->credit_used > 0)
            <tr><td>Crédit ILMAAN utilisé</td><td class="right">−{{ Money::fcfa($invoice->credit_used) }}</td></tr>
            <tr><td>Réglé en ligne</td><td class="right">{{ Money::fcfa($invoice->amountDue()) }}</td></tr>
        @endif
        <tr class="total"><td>Montant réglé ({{ $invoice->kind->label() }})</td><td class="right">{{ Money::fcfa($invoice->amount) }}</td></tr>
    </table>
    @if ($payment)
        <p class="muted">Référence de transaction : {{ $payment->provider_payment_id ?? $payment->idempotency_key }}</p>
    @endif
    {{-- TODO(owner): legal mentions on receipts (company id, address) — Q09 --}}
</body>
</html>
