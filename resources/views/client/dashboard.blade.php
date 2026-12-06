@php use App\Support\Money; @endphp
<x-layouts.client>
    <header class="rise">
        <p class="eyebrow">{{ now()->locale('fr')->isoFormat('dddd D MMMM') }}</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('auth_ui.hello', ['name' => \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name]) }}</h1>
    </header>

    <section class="rise rise-1 rounded-[var(--ilm-radius-lg)] bg-night p-6 text-white sm:p-8" aria-labelledby="next-action">
        <p id="next-action" class="text-xs font-semibold tracking-[0.14em] text-white/60 uppercase">{{ $settings->get('client.next_action_title', 'Votre prochaine action') }}</p>
        @if ($stageToReview)
            <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.review_stage', ['stage' => $stageToReview->label()]) }}</p>
            <p class="mt-1 text-white/75">{{ $stageToReview->project->title }} · {{ $stageToReview->project->number }}</p>
            <a href="{{ route('client.projects.show', $stageToReview->project_id) }}" class="btn btn-inverse mt-6">{{ __('client.review_cta') }}<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($nextInvoice)
            <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.invoice_due', ['number' => $nextInvoice->number]) }}</p>
            <p class="mt-1 text-3xl font-bold tabular-nums text-accent">{{ Money::fcfa($nextInvoice->amountDue()) }}</p>
            <a href="{{ route('client.invoices.show', $nextInvoice) }}" class="btn btn-inverse mt-6">{{ __('client.pay_cta') }}<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($draftBrief)
            <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.brief_draft', ['template' => $draftBrief->template->name]) }}</p>
            <a href="{{ route('client.briefs.show', $draftBrief) }}" class="btn btn-inverse mt-6">{{ __('client.brief_resume') }}<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($nextQuote)
            <p class="mt-3 text-2xl font-semibold tracking-tight">{{ __('client.quote_waiting', ['number' => $nextQuote->number]) }}</p>
            <a href="{{ route('client.quotes.show', $nextQuote) }}" class="btn btn-inverse mt-6">{{ __('client.quote_cta') }}<x-ui.icon name="arrow" class="nudge" /></a>
        @else
            <p class="mt-3 max-w-xl text-lg text-white/80">{{ $settings->get('client.empty_text', 'Aucune action en attente pour le moment.') }}</p>
        @endif
    </section>

    <section class="rise rise-2 grid gap-3 sm:grid-cols-2" aria-label="{{ __('client.shortcuts') }}">
        <a href="{{ route('client.projects') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_projects') }}</span><span class="text-2xl font-bold tabular-nums">{{ $projectCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.briefs') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_briefs') }}</span><span class="text-2xl font-bold tabular-nums">{{ $briefCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.billing') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_unpaid') }}</span><span class="text-2xl font-bold tabular-nums">{{ Money::fcfa($unpaidTotal) }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.favorites') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_favorites') }}</span><span class="text-2xl font-bold tabular-nums">{{ $favoriteCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="heart" class="size-5" /></span>
        </a>
        <a href="{{ route('client.academy') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_courses') }}</span><span class="text-2xl font-bold tabular-nums">{{ $courseCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        @if ($bookingCount > 0)
            <a href="{{ route('client.bookings') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
                <span><span class="block text-sm text-muted">{{ __('sawa.title') }}</span><span class="text-2xl font-bold tabular-nums">{{ $bookingCount }}</span></span>
                <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
            </a>
        @endif
        {{-- Always shown: a client given an access code enters it from there. --}}
        <a href="{{ route('client.products') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">{{ __('client.stat_products') }}</span><span class="text-2xl font-bold tabular-nums">{{ $productCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.preferences') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span class="font-semibold">{{ __('client.preferences_title') }}</span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        @if ($isPartner)
            <a href="{{ route('client.partner') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
                <span class="font-semibold">{{ __('partners.dashboard_card') }}</span>
                <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
            </a>
        @endif
        @if ($referralsOpen || $creditBalance > 0)
            <a href="{{ route('client.referrals') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
                <span><span class="block text-sm text-muted">{{ __('referrals.title') }}</span><span class="text-2xl font-bold tabular-nums">{{ \App\Support\Money::fcfa($creditBalance) }}</span></span>
                <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
            </a>
        @endif
    </section>
</x-layouts.client>
