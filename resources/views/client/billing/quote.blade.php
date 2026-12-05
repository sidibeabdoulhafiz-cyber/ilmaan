@php use App\Support\Money; @endphp
<x-layouts.client :title="__('client.quote_title', ['number' => $quote->number])" active="/espace/factures">
    <a href="{{ route('client.billing') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ __('client.billing_title') }}</a>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ __('client.quote_title', ['number' => $quote->number]) }}</h1>
            @if ($quote->valid_until)<p class="mt-1 text-muted">{{ __('client.valid_until', ['date' => $quote->valid_until->format('d/m/Y')]) }}</p>@endif
        </div>
        <x-ui.status :status="$quote->status" />
    </header>

    <section class="card overflow-x-auto">
        <table class="data-table">
            <caption class="sr-only">{{ __('client.quote_lines') }}</caption>
            <thead><tr><th scope="col">{{ __('client.line_label') }}</th><th scope="col" class="text-right">{{ __('client.line_quantity') }}</th><th scope="col" class="text-right">{{ __('client.line_amount') }}</th></tr></thead>
            <tbody>
                @foreach ($quote->lines as $line)
                    <tr><td>{{ $line->label }}</td><td class="text-right tabular-nums">{{ $line->quantity }}</td><td class="text-right tabular-nums">{{ Money::fcfa($line->quantity * $line->unit_price) }}</td></tr>
                @endforeach
                @if ($quote->coupon?->type === \App\Enums\CouponType::FreeService)
                    <tr><td>{{ $quote->coupon->benefit() }}</td><td class="text-right tabular-nums">1</td><td class="text-right tabular-nums">{{ Money::fcfa(0) }}</td></tr>
                @endif
            </tbody>
            <tfoot>
                @if ($quote->discount > 0)
                    <tr><td colspan="2" class="pt-3">{{ __('client.quote_subtotal') }}</td><td class="pt-3 text-right tabular-nums">{{ Money::fcfa($quote->subtotal()) }}</td></tr>
                    <tr><td colspan="2" class="pb-3 text-accent-text">{{ __('client.quote_discount', ['code' => $quote->coupon?->code]) }} ({{ $quote->coupon?->benefit() }})</td><td class="pb-3 text-right tabular-nums text-accent-text">−{{ Money::fcfa($quote->discount) }}</td></tr>
                @endif
                <tr><td colspan="2" class="border-t-2 border-ink pt-3 font-semibold">{{ __('client.quote_total') }}</td><td class="border-t-2 border-ink pt-3 text-right text-lg font-bold tabular-nums">{{ Money::fcfa($quote->total) }}</td></tr>
            </tfoot>
        </table>
        @if ($quote->notes)<p class="mt-5 whitespace-pre-line text-muted">{{ $quote->notes }}</p>@endif
    </section>

    @can('accept', $quote)
        @if ($quote->coupon)
            <form method="POST" action="{{ route('client.quotes.coupon.remove', $quote) }}" class="flex flex-wrap items-center justify-between gap-3">
                @csrf @method('DELETE')
                <p class="text-sm text-muted">{{ __('client.coupon_label') }} : <span class="font-semibold text-ink">{{ $quote->coupon->code }}</span> · {{ $quote->coupon->benefit() }}</p>
                <button class="link text-sm">{{ __('client.coupon_remove') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('client.quotes.coupon', $quote) }}" class="grid gap-2" data-busy>
                @csrf
                <label for="coupon-code" class="text-sm font-semibold">{{ __('client.coupon_label') }}</label>
                <div class="flex gap-2">
                    <input id="coupon-code" name="code" value="{{ old('code') }}" maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="{{ __('client.coupon_placeholder') }}" class="field min-w-0 flex-1 uppercase" required>
                    <button class="btn btn-outline shrink-0"><span class="spinner busy-spinner"></span>{{ __('client.coupon_apply') }}</button>
                </div>
            </form>
        @endif
        <form method="POST" action="{{ route('client.quotes.accept', $quote) }}" class="card grid gap-4 border-ink sm:grid-cols-[1fr_auto] sm:items-center" data-busy>
            @csrf
            <p>{{ __('client.accept_note', ['amount' => Money::fcfa((int) round($quote->total * $quote->deposit_percent / 100)), 'percent' => $quote->deposit_percent]) }}</p>
            <button class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('client.accept_button') }}</button>
        </form>
    @endcan

    @foreach ($quote->invoices as $invoice)
        <a href="{{ route('client.invoices.show', $invoice) }}" class="card list-row !mx-0 !px-5">
            <span>{{ __('client.invoice_title', ['number' => $invoice->number]) }} · {{ $invoice->kind->label() }}</span><x-ui.status :status="$invoice->status" />
        </a>
    @endforeach
</x-layouts.client>
