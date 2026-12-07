@php use App\Enums\BookingStatus; use App\Enums\QuoteStatus; use App\Support\Money; @endphp
<x-layouts.client :title="__('sawa.title')" active="/espace/reservations">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('sawa.title') }}</h1>
    @if (session('status'))
        <p class="alert alert-success" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
    @endif

    @forelse ($bookings as $booking)
        @php
            $quote = $booking->quote;
            $invoice = $quote?->invoices->first(fn ($i) => ! $i->isPaid());
        @endphp
        <section class="card rise rise-1 grid gap-4" aria-labelledby="booking-{{ $booking->id }}">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="booking-{{ $booking->id }}" class="text-lg font-semibold">{{ $booking->space->name }}</h2>
                    <p class="text-sm text-muted">{{ $booking->when() }} · {{ $booking->number }}</p>
                </div>
                <x-ui.status :status="$booking->status" />
            </header>
            @if ($booking->status === BookingStatus::Requested)
                <p class="text-sm text-ink-soft">{{ __('sawa.next_requested') }}</p>
            @elseif ($booking->status === BookingStatus::Quoted && $quote && $quote->status !== QuoteStatus::Draft)
                <p class="text-sm text-ink-soft">{{ __('sawa.next_quoted') }}</p>
            @elseif ($booking->status === BookingStatus::Quoted)
                <p class="text-sm text-ink-soft">{{ __('sawa.next_requested') }}</p>
            @elseif ($booking->status === BookingStatus::Confirmed)
                <p class="text-sm text-ink-soft">{{ __('sawa.next_confirmed') }}</p>
            @elseif ($booking->status === BookingStatus::Declined && $booking->decline_reason)
                <p class="text-sm text-ink-soft">{{ __('sawa.reason') }} {{ $booking->decline_reason }}</p>
            @endif
            <div class="flex flex-wrap gap-3">
                @if ($invoice && $booking->status !== BookingStatus::Cancelled)
                    <a href="{{ route('client.invoices.show', $invoice) }}" class="btn btn-primary">{{ __('sawa.pay_deposit', ['amount' => Money::fcfa($invoice->amountDue())]) }}<x-ui.icon name="arrow" class="nudge" /></a>
                @elseif ($quote && $quote->status === QuoteStatus::Sent)
                    <a href="{{ route('client.quotes.show', $quote) }}" class="btn btn-primary">{{ __('sawa.see_quote') }}<x-ui.icon name="arrow" class="nudge" /></a>
                @endif
                @can('cancel', $booking)
                    <form method="POST" action="{{ route('client.bookings.cancel', $booking) }}" onsubmit="return confirm(@js(__('sawa.cancel_confirm')))">
                        @csrf
                        <button class="btn btn-outline">{{ __('sawa.cancel') }}</button>
                    </form>
                @endcan
            </div>
        </section>
    @empty
        <p class="card text-muted">{{ __('sawa.empty') }}</p>
    @endforelse
</x-layouts.client>
