@php use App\Support\Money; @endphp
<x-layouts.client :title="__('referrals.title')" active="/espace/parrainage">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('referrals.title') }}</h1>

    @if ($open && $code)
        <section class="card rise rise-1 grid gap-4" aria-labelledby="share-title">
            <h2 id="share-title" class="text-lg font-semibold">{{ __('referrals.your_link') }}</h2>
            <p class="text-ink-soft">{{ __('referrals.intro') }}</p>
            <p class="text-sm text-muted">{{ __('referrals.your_code') }} : <span class="font-semibold tabular-nums text-ink">{{ $code->code }}</span></p>
            @include('client.referrals._share', ['code' => $code])
            <p class="text-sm text-muted">{{ __('referrals.delay', ['days' => $safetyDays]) }}</p>
        </section>
    @elseif (! $open)
        <p class="alert alert-info rise rise-1">{{ __('referrals.disabled') }}</p>
    @endif

    <section class="rise rise-2 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="{{ __('referrals.stats_title') }}">
        @foreach ([
            __('referrals.clicks') => $code?->clicks ?? 0,
            __('referrals.signups') => $signups,
            __('referrals.paid') => $paid,
            __('referrals.earned') => Money::fcfa($earned),
        ] as $label => $value)
            <div class="card"><span class="block text-sm text-muted">{{ $label }}</span><span class="text-xl font-bold tabular-nums">{{ $value }}</span></div>
        @endforeach
    </section>

    <section class="card rise rise-2 grid gap-2" aria-labelledby="balance-title">
        <h2 id="balance-title" class="text-lg font-semibold">{{ __('referrals.balance_title') }}</h2>
        <p class="text-3xl font-bold tabular-nums">{{ Money::fcfa($balance) }}</p>
        <p class="text-sm text-muted">{{ __('referrals.balance_hint') }}</p>
    </section>

    @if ($birthdayOffer)
        <form method="POST" action="{{ route('client.birthday') }}" class="card rise rise-2 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end" data-busy>
            @csrf
            <div class="grid gap-1 sm:col-span-2">
                <h2 class="text-lg font-semibold">{{ __('referrals.birthday_title') }}</h2>
                <p class="text-sm text-muted">{{ __('referrals.birthday_text') }}</p>
            </div>
            <x-field name="birth_date" type="date" :label="__('referrals.birthday_label')" :value="$birthDate?->format('Y-m-d')" autocomplete="bday" />
            <button class="btn btn-outline"><span class="spinner busy-spinner"></span>{{ __('referrals.birthday_save') }}</button>
        </form>
    @endif

    <section class="card rise rise-3 grid gap-3" aria-labelledby="rewards-title">
        <h2 id="rewards-title" class="text-lg font-semibold">{{ __('referrals.rewards_title') }}</h2>
        @forelse ($grants as $grant)
            <article class="flex flex-wrap items-start justify-between gap-3 border-t border-line pt-3 first-of-type:border-0 first-of-type:pt-0">
                <div class="min-w-0">
                    <p class="font-semibold tabular-nums">{{ Money::fcfa($grant->amount) }}</p>
                    <p class="text-sm text-ink-soft">
                        {{ $grant->referral->referee_id === $grant->user_id ? __('referrals.reward_welcome') : __('referrals.reward_for', ['name' => \Illuminate\Support\Str::before($grant->referral->referee->name, ' ')]) }}
                    </p>
                    @if ($grant->isPending())
                        <p class="text-sm text-muted">{{ $grant->needs_review ? __('referrals.in_review') : __('referrals.available_on', ['date' => $grant->available_at->translatedFormat('j F Y')]) }}</p>
                    @elseif ($grant->status === \App\Enums\RewardGrantStatus::Acquired && $grant->expires_at)
                        <p class="text-sm text-muted">{{ __('referrals.expires_on', ['date' => $grant->expires_at->translatedFormat('j F Y')]) }}</p>
                    @endif
                </div>
                <x-ui.status :status="$grant->status" />
            </article>
        @empty
            <p class="empty-state">{{ __('referrals.rewards_empty') }}</p>
        @endforelse
    </section>

    <section class="card rise rise-3 grid gap-3" aria-labelledby="history-title">
        <h2 id="history-title" class="text-lg font-semibold">{{ __('referrals.history_title') }}</h2>
        @forelse ($ledger as $entry)
            <div class="flex items-start justify-between gap-3 border-t border-line pt-3 first-of-type:border-0 first-of-type:pt-0">
                <div class="min-w-0">
                    <p>{{ $entry->reason->label() }}</p>
                    <p class="text-sm text-muted">{{ $entry->created_at->translatedFormat('j F Y') }}</p>
                </div>
                <p class="shrink-0 text-right font-semibold tabular-nums {{ $entry->amount > 0 ? 'text-success' : '' }}">{{ ($entry->amount > 0 ? '+' : '−').Money::fcfa(abs($entry->amount)) }}</p>
            </div>
        @empty
            <p class="empty-state">{{ __('referrals.history_empty') }}</p>
        @endforelse
    </section>
    <a href="{{ route('client.partner') }}" class="card rise rise-3 group flex items-center justify-between gap-3 transition-colors duration-200 hover:border-ink">
        <span><span class="block font-semibold">{{ __('partners.cta_title') }}</span><span class="text-sm text-muted">{{ __('partners.cta_text') }}</span></span>
        <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
    </a>
</x-layouts.client>
