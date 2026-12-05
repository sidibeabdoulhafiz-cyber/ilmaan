<x-layouts.client :title="__('client.projects_title')" active="/espace/projets">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('client.projects_title') }}</h1>
    <section class="card rise rise-1" aria-label="{{ __('client.projects_list') }}">
        @forelse ($projects as $project)
            @php $current = $project->currentStage(); @endphp
            <a href="{{ route('client.projects.show', $project) }}" class="list-row">
                <span class="min-w-0">
                    <span class="block font-semibold">{{ $project->title }}</span>
                    <span class="text-sm text-muted">{{ $project->number }}@if ($current) · {{ $current->label() }}@endif</span>
                </span>
                @if ($current?->isAwaitingClient())
                    <span class="status status-warning">{{ __('client.awaiting_you') }}</span>
                @else
                    <x-ui.status :status="$project->status" />
                @endif
            </a>
        @empty
            <p class="empty-state">{{ __('client.projects_empty') }}</p>
        @endforelse
    </section>
</x-layouts.client>
