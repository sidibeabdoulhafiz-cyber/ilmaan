@php use App\Support\Money; $price = (int) $session->seatPrice(); $left = $session->seatsLeft(); @endphp
<x-layouts.client :title="__('academy.enroll_title')" active="/espace/formations">
    <a href="{{ $session->course->publicUrl() }}" class="inline-flex min-h-12 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ $session->course->title }}</a>
    <header>
        <p class="eyebrow">{{ __('academy.enroll_title') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ $session->course->title }}</h1>
        <p class="mt-2 text-muted">{{ $session->when() }} · {{ $session->mode->label() }}</p>
    </header>

    @if ($session->isOpen())
        <form method="POST" action="{{ route('client.academy.enroll.store', $session) }}" class="card grid gap-4" data-busy>
            @csrf
            <div class="grid gap-1.5">
                <label for="seats" class="label">{{ __('academy.seats') }}</label>
                <input id="seats" name="seats" type="number" min="1" max="{{ min(50, $left ?? 50) }}" value="{{ old('seats', 1) }}" inputmode="numeric" class="field" required>
                <p class="field-help">{{ __('academy.seats_help') }}@if ($left !== null) {{ trans_choice('academy.seats_left', $left, ['count' => $left]) }}@endif</p>
                @error('seats')<p class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>@enderror
            </div>
            <x-field name="organization" :label="__('academy.organization')" autocomplete="organization" maxlength="120" />
            @if ($price > 0)
                <p class="flex items-baseline justify-between border-t border-line pt-4"><span class="text-muted">{{ __('academy.total') }}</span>
                    <span id="enroll-total" class="text-2xl font-bold tabular-nums" aria-live="polite">{{ Money::fcfa($price * (int) old('seats', 1)) }}</span></p>
                <script>
                    // The total follows the number of seats (the server recomputes it).
                    document.getElementById('seats').addEventListener('input', (e) => {
                        const seats = Math.max(1, parseInt(e.target.value, 10) || 1);
                        document.getElementById('enroll-total').textContent = new Intl.NumberFormat('fr-FR').format({{ $price }} * seats) + ' FCFA';
                    });
                </script>
            @endif
            <button class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ $price > 0 ? __('academy.enroll_submit') : __('academy.enroll_free') }}<x-ui.icon name="arrow" class="nudge" /></button>
        </form>
    @else
        <p class="alert alert-info">{{ __('academy.session_closed') }}</p>
    @endif
</x-layouts.client>
