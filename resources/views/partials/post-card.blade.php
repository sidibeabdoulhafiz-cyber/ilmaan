{{-- One « Conseils » article in a list. --}}
@php /** @var \App\Models\Post $post */ @endphp
<article class="work-card group" style="--cover-ratio: 16 / 9">
    <div class="work-media" @if ($post->cover_placeholder) style="background-image:url('{{ $post->cover_placeholder }}')" @endif>
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl(1200) }}" srcset="{{ $post->coverSrcset() }}" sizes="(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw"
                 width="{{ $post->cover_width }}" height="{{ $post->cover_height }}" alt="{{ $post->cover_alt }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async">
        @endif
    </div>
    <div class="grid gap-1.5">
        <p class="text-sm text-muted"><time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time> · {{ $post->readingMinutes() }} {{ $settings->text('blog.minutes') }}</p>
        <h{{ $headingLevel ?? 3 }} class="text-lg font-semibold tracking-tight text-balance"><a href="{{ $post->publicUrl() }}" class="stretched">{{ $post->title }}</a></h{{ $headingLevel ?? 3 }}>
        <p class="text-ink-soft">{{ \Illuminate\Support\Str::limit($post->summary(), 140) }}</p>
    </div>
</article>
