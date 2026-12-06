@php use App\Support\Money; @endphp
<x-layouts.client :title="__('academy.title')" active="/espace/formations">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('academy.title') }}</h1>
    @if (session('status'))
        <p class="alert alert-success" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
    @endif

    @forelse ($enrollments as $enrollment)
        @php $session = $enrollment->session; @endphp
        <section class="card rise rise-1 grid gap-4" aria-labelledby="enrollment-{{ $enrollment->id }}">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="enrollment-{{ $enrollment->id }}" class="text-lg font-semibold">{{ $session->course->title }}</h2>
                    <p class="text-sm text-muted">{{ $session->when() }}</p>
                </div>
                <x-ui.status :status="$enrollment->status" />
            </header>

            <dl class="grid gap-0 text-sm">
                @if ($enrollment->seats > 1 || $enrollment->organization)
                    <div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('academy.seats') }}</dt><dd class="font-medium">{{ $enrollment->seats }}@if ($enrollment->organization) · {{ $enrollment->organization }}@endif</dd></div>
                @endif
                @if ($session->location)
                    <div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('academy.where') }}</dt><dd class="text-right font-medium">{{ $session->location }}</dd></div>
                @endif
                @if ($session->trainer)
                    <div class="flex justify-between gap-3 border-t border-line py-3"><dt class="text-muted">{{ __('academy.trainer') }}</dt><dd class="font-medium">{{ $session->trainer->name }}</dd></div>
                @endif
            </dl>

            @if ($enrollment->invoice && ! $enrollment->invoice->isPaid() && ! $enrollment->isConfirmed())
                <a href="{{ route('client.invoices.show', $enrollment->invoice) }}" class="btn btn-primary w-full sm:w-auto sm:justify-self-start">{{ __('academy.pay', ['amount' => Money::fcfa($enrollment->invoice->amountDue())]) }}<x-ui.icon name="arrow" class="nudge" /></a>
            @endif

            @can('attend', $enrollment)
                <div class="flex flex-wrap gap-3">
                    @if ($session->meeting_url && $session->ends_at->isFuture())
                        <a href="{{ $session->meeting_url }}" class="btn btn-primary" target="_blank" rel="noopener noreferrer">{{ __('academy.join') }}<x-ui.icon name="arrow-up-right" /></a>
                    @endif
                    @if ($enrollment->certificate)
                        <a href="{{ route('client.academy.certificate', $enrollment) }}" class="btn btn-outline"><x-ui.icon name="download" />{{ __('academy.certificate') }}</a>
                    @endif
                </div>
                @if ($session->materials)
                    <div>
                        <h3 class="text-sm font-semibold">{{ __('academy.materials') }}</h3>
                        <ul class="mt-1">
                            @foreach ($session->materials as $index => $path)
                                <li><a href="{{ route('client.academy.material', [$enrollment, $index]) }}" class="tap link text-sm"><x-ui.icon name="download" class="mr-2 size-4" />{{ \Illuminate\Support\Str::after(basename($path), '-') }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endcan

            @can('evaluate', $enrollment)
                @if ($enrollment->evaluation === null)
                    <form method="POST" action="{{ route('client.academy.evaluate', $enrollment) }}" class="grid gap-4 border-t border-line pt-4" data-busy>
                        @csrf
                        <fieldset class="grid gap-2">
                            <legend class="label">{{ __('academy.rating') }}</legend>
                            <div class="grid grid-cols-5 gap-2">
                                @foreach (__('academy.rating_values') as $value => $label)
                                    <label class="choice-card justify-center text-center text-sm"><input type="radio" name="rating" value="{{ $value }}" required> <span>{{ $value }}<span class="sr-only"> — {{ $label }}</span></span></label>
                                @endforeach
                            </div>
                            @error('rating')<p class="field-error">{{ $message }}</p>@enderror
                        </fieldset>
                        <fieldset class="grid gap-2">
                            <legend class="label">{{ __('academy.recommend') }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="choice-card"><input type="radio" name="would_recommend" value="1"> <span>{{ __('academy.yes') }}</span></label>
                                <label class="choice-card"><input type="radio" name="would_recommend" value="0"> <span>{{ __('academy.no') }}</span></label>
                            </div>
                        </fieldset>
                        <div class="grid gap-1.5">
                            <label for="comment-{{ $enrollment->id }}" class="label">{{ __('academy.comment') }}</label>
                            <textarea id="comment-{{ $enrollment->id }}" name="comment" rows="3" maxlength="2000" class="field"></textarea>
                        </div>
                        <button class="btn btn-primary justify-self-start"><span class="spinner busy-spinner"></span>{{ __('academy.evaluate_submit') }}</button>
                    </form>
                @else
                    <p class="text-sm text-muted">{{ __('academy.evaluated') }}</p>
                @endif
            @endcan
        </section>
    @empty
        <section class="card rise rise-1">
            <p class="empty-state">{{ __('academy.empty') }}</p>
        </section>
    @endforelse
</x-layouts.client>
