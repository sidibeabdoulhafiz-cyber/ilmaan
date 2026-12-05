<x-layouts.client title="Mes projets" active="/espace/projets">
    <h1 class="rise text-3xl font-bold tracking-tight">Mes projets</h1>
    <section class="card rise rise-1" aria-label="Liste des projets">
        @forelse ($projects as $project)
            @php $current = $project->currentStage(); @endphp
            <a href="{{ route('client.projects.show', $project) }}" class="list-row">
                <span class="min-w-0">
                    <span class="block font-semibold">{{ $project->title }}</span>
                    <span class="text-sm text-muted">{{ $project->number }}@if ($current) · {{ $current->label() }}@endif</span>
                </span>
                @if ($current?->isAwaitingClient())
                    <span class="status status-warning">Votre avis est attendu</span>
                @else
                    <x-ui.status :status="$project->status" />
                @endif
            </a>
        @empty
            <p class="empty-state">Aucun projet pour le moment. Votre projet s’ouvre dès l’envoi de votre brief.</p>
        @endforelse
    </section>
</x-layouts.client>
