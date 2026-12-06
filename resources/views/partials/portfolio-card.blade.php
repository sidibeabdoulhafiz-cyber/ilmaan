{{-- One case study in a grid. The "Vu" marker is added on the device only (no tracking of visitors). --}}
@php /** @var \App\Models\PortfolioItem $item */ @endphp
<article class="work-card group" data-portfolio-id="{{ $item->id }}">
    <div class="work-media" @if ($item->cover) style="background-image:url('{{ $item->cover->placeholder }}')" @endif>
        @if ($item->cover)
            <img src="{{ $item->cover->url(1200) }}" srcset="{{ $item->cover->srcset() }}" sizes="(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw"
                 width="{{ $item->cover->width }}" height="{{ $item->cover->height }}" alt="{{ $item->cover->alt }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async">
        @endif
        <span class="seen-dot"><x-ui.icon name="check" class="size-3.5" />Vu</span>
    </div>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h{{ $headingLevel ?? 3 }} class="text-lg font-semibold tracking-tight"><a href="{{ $item->publicUrl() }}" class="stretched">{{ $item->title }}</a></h{{ $headingLevel ?? 3 }}>
            <p class="text-sm text-muted">{{ collect([$item->client_name, $item->category])->filter()->implode(' · ') }}</p>
        </div>
        @if (($item->reactions_count ?? 0) > 0)
            <span class="inline-flex shrink-0 items-center gap-1 text-sm text-muted tabular-nums" aria-label="{{ $item->reactions_count }} cœur(s)"><x-ui.icon name="heart" class="size-4" />{{ $item->reactions_count }}</span>
        @endif
    </div>
</article>
