@php use App\Support\Money; @endphp
<x-layouts.client :title="__('client.invoice_title', ['number' => $invoice->number])" active="/espace/factures">
    <a href="{{ route('client.billing') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ __('client.billing_title') }}</a>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="eyebrow">{{ $invoice->kind->label() }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ __('client.invoice_title', ['number' => $invoice->number]) }}</h1>
        </div>
        <x-ui.status :status="$invoice->status" />
    </header>

    <section class="card">
        <p class="text-sm text-muted">{{ __('client.amount') }}</p>
        <p class="text-4xl font-bold tracking-tight tabular-nums">{{ Money::fcfa($invoice->amount) }}</p>
        <dl class="mt-6 grid gap-0 text-sm">
            @if ($invoice->credit_used > 0)
                <div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('client.credit_line') }}</dt><dd class="font-medium tabular-nums">−{{ Money::fcfa($invoice->credit_used) }}</dd></div>
                @unless ($invoice->isPaid())<div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('client.amount_due') }}</dt><dd class="font-semibold tabular-nums">{{ Money::fcfa($invoice->amountDue()) }}</dd></div>@endunless
            @endif
            @if ($invoice->enrollment)<div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('academy.certificate_course') }}</dt><dd class="text-right"><a class="link" href="{{ route('client.academy') }}">{{ $invoice->enrollment->session->course->title }}</a></dd></div>@endif
            @if ($invoice->license)<div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('products.buy_title') }}</dt><dd class="text-right"><a class="link" href="{{ route('client.products') }}">{{ $invoice->license->product->title }}</a></dd></div>@endif
            @if ($invoice->quote)<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">{{ __('client.quote') }}</dt><dd><a class="link" href="{{ route('client.quotes.show', $invoice->quote) }}">{{ $invoice->quote->number }}</a></dd></div>@endif
            @if ($invoice->due_at && ! $invoice->isPaid())<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">{{ __('client.pay_before') }}</dt><dd class="font-medium">{{ $invoice->due_at->format('d/m/Y') }}</dd></div>@endif
            @if ($invoice->paid_at)<div class="flex justify-between border-t border-line py-3"><dt class="text-muted">{{ __('client.paid_on') }}</dt><dd class="font-medium">{{ $invoice->paid_at->format('d/m/Y') }}</dd></div>@endif
        </dl>
    </section>

    @error('credit')<p class="alert alert-danger" role="alert">{{ $message }}</p>@enderror

    @can('pay', $invoice)
        @if ($creditBalance > 0)
            <form method="POST" action="{{ route('client.invoices.credit', $invoice) }}" class="card grid gap-3" data-busy>
                @csrf
                <h2 class="text-lg font-semibold">{{ __('client.credit_title') }}</h2>
                <p class="text-muted">{{ __('client.credit_available', ['amount' => Money::fcfa($creditBalance)]) }}</p>
                <button class="btn btn-outline w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('client.credit_button', ['amount' => Money::fcfa(min($creditBalance, $invoice->amountDue()))]) }}</button>
            </form>
        @endif
        <form method="POST" action="{{ route('client.invoices.pay', $invoice) }}" class="card grid gap-4 border-ink" data-busy>
            @csrf
            <p class="text-muted">{{ __('client.pay_note') }}</p>
            <button class="btn btn-primary btn-lg w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('client.pay_button', ['amount' => Money::fcfa($invoice->amountDue())]) }}<x-ui.icon name="arrow" class="nudge" /></button>
            <p class="text-sm text-muted">{{ __('client.pay_terms') }} <a href="{{ \App\Models\LegalPage::urlFor(\App\Enums\LegalPageKey::TermsOfSale) }}" class="link" target="_blank" rel="noopener">{{ __('client.pay_terms_link') }}</a>.</p>
        </form>
        @include('client.billing._transfer')
    @endcan

    @if ($invoice->isPaid())
        <a href="{{ route('client.invoices.receipt', $invoice) }}" class="btn btn-outline justify-self-start"><x-ui.icon name="download" />{{ __('client.receipt') }}</a>
    @endif

    @if ($invoice->payments->isNotEmpty())
        <section class="card" aria-labelledby="payments-title">
            <h2 id="payments-title" class="text-lg font-semibold">{{ __('client.payment_attempts') }}</h2>
            <div class="mt-3">
                @foreach ($invoice->payments->sortByDesc('id') as $payment)
                    <div class="list-row hover:bg-transparent"><span class="text-sm tabular-nums">{{ $payment->created_at?->format('d/m/Y H:i') }}</span><x-ui.status :status="$payment->status" /></div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.client>
