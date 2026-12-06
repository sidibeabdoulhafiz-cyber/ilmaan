@php
    use App\Enums\PriceUnit;
    use App\Support\Money;
    $unit = $space->price_unit;
    $times = $unit->usesTimes();
    $nights = $unit === PriceUnit::Night;
    $today = now()->toDateString();
@endphp
<x-layouts.client :title="__('sawa.request_title')" active="/espace/reservations">
    <a href="{{ $space->publicUrl() }}" class="inline-flex min-h-12 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ $space->name }}</a>
    <header>
        <p class="eyebrow">{{ __('sawa.request_title') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ $space->name }}</h1>
        <p class="mt-2 text-muted">{{ $space->kind->label() }}@if ($space->price) · {{ Money::fcfa($space->price) }} {{ $unit->per() }}@endif</p>
    </header>

    <form method="POST" action="{{ route('client.bookings.store', $space) }}" class="card grid gap-4" data-busy data-booking-form
          data-unit="{{ $unit->value }}" data-price="{{ (int) $space->price }}">
        @csrf
        <div @class(['grid gap-4', 'sm:grid-cols-2' => ! $times])>
            <x-field name="start_date" type="date" :label="$times ? __('sawa.start_date') : ($nights ? __('sawa.start_date_nights') : __('sawa.start_date_days'))" min="{{ $today }}" required />
            @unless ($times)
                <x-field name="end_date" type="date" :label="$nights ? __('sawa.end_date_nights') : __('sawa.end_date_days')" min="{{ $today }}" required />
            @endunless
        </div>
        @if ($times)
            <div class="grid grid-cols-2 gap-4">
                <x-field name="start_time" type="time" :label="__('sawa.start_time')" step="900" required />
                <x-field name="end_time" type="time" :label="__('sawa.end_time')" step="900" required />
            </div>
        @endif
        <x-field name="guests" type="number" :label="__('sawa.guests')" inputmode="numeric" min="1" :max="$space->capacity"
                 :hint="$space->capacity ? __('sawa.guests_help', ['count' => $space->capacity]) : null" />
        <x-field name="event_type" :label="__('sawa.event_type')" maxlength="120" :placeholder="__('sawa.event_type_placeholder')" />
        <div class="grid gap-1.5">
            <label for="message" class="label">{{ __('sawa.message') }}</label>
            <textarea id="message" name="message" rows="4" maxlength="2000" class="field" aria-describedby="message-help">{{ old('message') }}</textarea>
            <p id="message-help" class="field-help">{{ __('sawa.message_help') }}</p>
            @error('message')<p class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
        </div>
        @if ($space->price)
            <div class="border-t border-line pt-4">
                <p class="flex items-baseline justify-between"><span class="text-muted">{{ __('sawa.estimate') }}</span>
                    <span data-estimate class="text-2xl font-bold tabular-nums" aria-live="polite">—</span></p>
                <p class="field-help">{{ __('sawa.estimate_help') }}</p>
            </div>
        @endif
        <button class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('sawa.submit') }}<x-ui.icon name="arrow" class="nudge" /></button>
    </form>

    <section class="card grid gap-3" aria-labelledby="taken-title">
        <h2 id="taken-title" class="text-lg font-semibold">{{ __('sawa.taken') }}</h2>
        @include('partials.taken-periods', ['taken' => $taken, 'empty' => __('sawa.taken_none')])
    </section>

    @if ($space->price)
        <script>
            // Indicative total while the client picks dates; the quote is computed on the server.
            (() => {
                const form = document.querySelector('[data-booking-form]');
                const out = form.querySelector('[data-estimate]');
                const price = Number(form.dataset.price), unit = form.dataset.unit;
                const value = (name) => form.elements[name]?.value || '';
                const update = () => {
                    let units = 0;
                    if (unit === 'event') units = value('start_date') ? 1 : 0;
                    if (unit === 'hour' && value('start_time') && value('end_time')) {
                        const [h1, m1] = value('start_time').split(':').map(Number), [h2, m2] = value('end_time').split(':').map(Number);
                        units = Math.max(0, Math.ceil(((h2 * 60 + m2) - (h1 * 60 + m1)) / 60));
                    }
                    if ((unit === 'day' || unit === 'night') && value('start_date') && value('end_date')) {
                        const days = Math.round((new Date(value('end_date')) - new Date(value('start_date'))) / 86400000);
                        units = unit === 'day' ? days + 1 : days;
                    }
                    out.textContent = units > 0 ? new Intl.NumberFormat('fr-FR').format(units * price) + ' FCFA' : '—';
                };
                form.addEventListener('input', update);
                update();
            })();
        </script>
    @endif
</x-layouts.client>
