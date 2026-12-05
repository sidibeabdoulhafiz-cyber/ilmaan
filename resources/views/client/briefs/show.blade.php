<x-layouts.client :title="$brief->template->name" active="/espace/briefs">
    <a href="{{ route('client.briefs') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-muted hover:text-ink"><x-ui.icon name="arrow-left" />{{ __('client.briefs_title') }}</a>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ $brief->template->name }}</h1>
            @if ($brief->pack)<p class="mt-1 text-muted">{{ __('client.brief_pack', ['name' => $brief->pack->name]) }}</p>@endif
        </div>
        @unless ($brief->isEditable())<x-ui.status :status="$brief->status" />@endunless
    </header>

    @if ($brief->isEditable())
        <livewire:brief-wizard :brief="$brief" />
    @else
        @if ($brief->submitted_at)<p class="text-sm text-muted">{{ __('client.brief_sent', ['date' => $brief->submitted_at->format('d/m/Y')]) }}</p>@endif
        @foreach ($summary as $section => $items)
            <section class="card" aria-label="{{ $section }}">
                <h2 class="eyebrow">{{ $section }}</h2>
                <dl class="mt-3 grid">
                    @foreach ($items as $item)
                        <div class="grid gap-1 border-t border-line py-3 first:border-t-0 sm:grid-cols-3 sm:gap-4"><dt class="text-sm text-muted">{{ $item['label'] }}</dt><dd class="whitespace-pre-line font-medium sm:col-span-2">{{ $item['value'] }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endforeach
        <a href="{{ route('client.briefs.pdf', $brief) }}" class="btn btn-outline justify-self-start"><x-ui.icon name="download" />{{ __('client.brief_pdf') }}</a>
    @endif
</x-layouts.client>
