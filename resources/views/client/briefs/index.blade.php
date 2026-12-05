<x-layouts.client :title="__('client.briefs_title')" active="/espace/briefs">
    <header class="rise flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('client.briefs_title') }}</h1>
    </header>
    <section class="card rise rise-1" aria-label="{{ __('client.briefs_list') }}">
        @forelse ($briefs as $brief)
            <div class="list-row flex-wrap">
                <a href="{{ route('client.briefs.show', $brief) }}" class="flex min-w-0 flex-1 items-center justify-between gap-4">
                    <span class="min-w-0">
                        <span class="block font-semibold">{{ $brief->template->name }}</span>
                        <span class="text-sm text-muted">@if ($brief->pack){{ __('client.pack_prefix', ['name' => $brief->pack->name]) }} · @endif{{ ($brief->submitted_at ?? $brief->updated_at)->format('d/m/Y') }}</span>
                    </span>
                    <x-ui.status :status="$brief->status" />
                </a>
                @can('delete', $brief)
                    {{-- Two steps without script: open, then confirm. --}}
                    <details class="group">
                        <summary class="btn btn-ghost btn-sm cursor-pointer list-none text-muted" aria-label="{{ __('client.brief_delete_label', ['name' => $brief->template->name]) }}"><x-ui.icon name="trash" /><span class="sr-only sm:not-sr-only">{{ __('client.brief_delete') }}</span></summary>
                        <form method="POST" action="{{ route('client.briefs.destroy', $brief) }}" class="mt-2 grid gap-2">
                            @csrf
                            @method('DELETE')
                            <p class="text-sm text-muted">{{ __('client.brief_delete_hint') }}</p>
                            <button type="submit" class="btn btn-outline btn-sm">{{ __('client.brief_delete_confirm') }}</button>
                        </form>
                    </details>
                @endcan
            </div>
        @empty
            <p class="empty-state">{{ __('client.briefs_empty') }}</p>
        @endforelse
    </section>
</x-layouts.client>
