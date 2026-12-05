<x-layouts.client :title="__('client.briefs_title')" active="/espace/briefs">
    <header class="rise flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('client.briefs_title') }}</h1>
    </header>
    <section class="card rise rise-1" aria-label="{{ __('client.briefs_list') }}">
        @forelse ($briefs as $brief)
            <a href="{{ route('client.briefs.show', $brief) }}" class="list-row">
                <span>
                    <span class="block font-semibold">{{ $brief->template->name }}</span>
                    <span class="text-sm text-muted">@if ($brief->pack){{ __('client.pack_prefix', ['name' => $brief->pack->name]) }} · @endif{{ ($brief->submitted_at ?? $brief->updated_at)->format('d/m/Y') }}</span>
                </span>
                <x-ui.status :status="$brief->status" />
            </a>
        @empty
            <p class="empty-state">{{ __('client.briefs_empty') }}</p>
        @endforelse
    </section>
</x-layouts.client>
