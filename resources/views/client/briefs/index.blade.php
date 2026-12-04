<x-layouts.client title="Mes briefs" active="/espace/briefs">
    <header class="rise flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-3xl font-bold tracking-tight">Mes briefs</h1>
    </header>
    <section class="card rise rise-1" aria-label="Liste des briefs">
        @forelse ($briefs as $brief)
            <a href="{{ route('client.briefs.show', $brief) }}" class="list-row">
                <span>
                    <span class="block font-semibold">{{ $brief->template->name }}</span>
                    <span class="text-sm text-muted">@if ($brief->pack)Pack {{ $brief->pack->name }} · @endif{{ ($brief->submitted_at ?? $brief->updated_at)->format('d/m/Y') }}</span>
                </span>
                <x-ui.status :status="$brief->status" />
            </a>
        @empty
            <p class="empty-state">Aucun brief pour le moment. Choisissez un pack sur le site pour démarrer le vôtre.</p>
        @endforelse
    </section>
</x-layouts.client>
