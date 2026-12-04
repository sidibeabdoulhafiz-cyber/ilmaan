<x-layouts.client title="Mes briefs" active="/espace/briefs">
    <h1 class="text-2xl font-bold">Mes briefs</h1>
    <section class="card">
        @forelse ($briefs as $brief)
            <a href="{{ route('client.briefs.show', $brief) }}" class="tap flex items-center justify-between gap-3 border-t border-black/10 py-3 first:border-t-0">
                <span class="font-semibold">{{ $brief->template->name }}</span>
                <span class="text-sm text-muted">{{ $brief->status->label() }}</span>
            </a>
        @empty
            <p class="text-muted">Aucun brief pour le moment.</p>
        @endforelse
    </section>
</x-layouts.client>
