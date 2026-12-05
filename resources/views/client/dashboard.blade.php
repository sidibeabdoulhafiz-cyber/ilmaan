@php use App\Support\Money; @endphp
<x-layouts.client>
    <header class="rise">
        <p class="eyebrow">{{ now()->locale('fr')->isoFormat('dddd D MMMM') }}</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">{{ __('auth_ui.hello', ['name' => \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name]) }}</h1>
    </header>

    <section class="rise rise-1 rounded-[var(--ilm-radius-lg)] bg-night p-6 text-white sm:p-8" aria-labelledby="next-action">
        <p id="next-action" class="text-xs font-semibold tracking-[0.14em] text-white/60 uppercase">{{ $settings->get('client.next_action_title', 'Votre prochaine action') }}</p>
        @if ($stageToReview)
            <p class="mt-3 text-2xl font-semibold tracking-tight">Valider l’étape « {{ $stageToReview->label() }} »</p>
            <p class="mt-1 text-white/75">{{ $stageToReview->project->title }} · {{ $stageToReview->project->number }}</p>
            <a href="{{ route('client.projects.show', $stageToReview->project_id) }}" class="btn btn-inverse mt-6">Donner mon avis<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($nextInvoice)
            <p class="mt-3 text-2xl font-semibold tracking-tight">Facture {{ $nextInvoice->number }} à régler</p>
            <p class="mt-1 text-3xl font-bold tabular-nums text-accent">{{ Money::fcfa($nextInvoice->amount) }}</p>
            <a href="{{ route('client.invoices.show', $nextInvoice) }}" class="btn btn-inverse mt-6">Voir et payer<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($draftBrief)
            <p class="mt-3 text-2xl font-semibold tracking-tight">Votre brief « {{ $draftBrief->template->name }} » est en cours.</p>
            <a href="{{ route('client.briefs.show', $draftBrief) }}" class="btn btn-inverse mt-6">Reprendre mon brief<x-ui.icon name="arrow" class="nudge" /></a>
        @elseif ($nextQuote)
            <p class="mt-3 text-2xl font-semibold tracking-tight">Devis {{ $nextQuote->number }} en attente de votre réponse.</p>
            <a href="{{ route('client.quotes.show', $nextQuote) }}" class="btn btn-inverse mt-6">Voir le devis<x-ui.icon name="arrow" class="nudge" /></a>
        @else
            <p class="mt-3 max-w-xl text-lg text-white/80">{{ $settings->get('client.empty_text', 'Aucune action en attente pour le moment.') }}</p>
        @endif
    </section>

    <section class="rise rise-2 grid gap-3 sm:grid-cols-2" aria-label="Raccourcis">
        <a href="{{ route('client.projects') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">Projets</span><span class="text-2xl font-bold tabular-nums">{{ $projectCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.briefs') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">Briefs</span><span class="text-2xl font-bold tabular-nums">{{ $briefCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.billing') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">Reste à payer</span><span class="text-2xl font-bold tabular-nums">{{ Money::fcfa($unpaidTotal) }}</span></span>
            <span class="arrow-link"><x-ui.icon name="arrow" class="size-5" /></span>
        </a>
        <a href="{{ route('client.favorites') }}" class="card group flex items-center justify-between transition-colors duration-200 hover:border-ink">
            <span><span class="block text-sm text-muted">Mes favoris</span><span class="text-2xl font-bold tabular-nums">{{ $favoriteCount }}</span></span>
            <span class="arrow-link"><x-ui.icon name="heart" class="size-5" /></span>
        </a>
    </section>
</x-layouts.client>
