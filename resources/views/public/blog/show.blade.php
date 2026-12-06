@php
    $description = $post->seo_description ?: $post->summary();
    $image = $post->coverUrl(1200);
    $data = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $description,
        'image' => $image,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'mainEntityOfPage' => $post->publicUrl(),
        'author' => ['@type' => 'Organization', 'name' => $entity->name, 'url' => url($entity->publicPath())],
        'publisher' => ['@type' => 'Organization', 'name' => $portal->name, 'url' => url('/')],
    ]);
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$post->seo_title ?: $post->title.' — '.$entity->name" :description="$description" :canonical="$post->publicUrl()"
    :image="$image" og-type="article"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$settings->text('blog.label'), route('posts.index', $entity->slug)], [$post->title, $post->publicUrl()]]">
    <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <article class="container-page pt-10 pb-16 md:pt-16" aria-labelledby="post-title">
        <div class="mx-auto max-w-[68ch]">
            <nav aria-label="Fil d’Ariane" class="rise flex flex-wrap items-center gap-2 text-sm text-muted">
                <a href="{{ url($entity->publicPath()) }}" class="tap hover:text-ink">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                <a href="{{ route('posts.index', $entity->slug) }}" class="tap hover:text-ink">{{ $settings->text('blog.label') }}</a>
            </nav>
            <h1 id="post-title" class="rise rise-1 mt-5 text-4xl font-bold tracking-tight text-balance sm:text-5xl">{{ $post->title }}</h1>
            <p class="rise rise-2 mt-4 text-sm text-muted">
                <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j F Y') }}</time> · {{ $post->readingMinutes() }} {{ $settings->text('blog.minutes') }}
            </p>
            @if ($post->excerpt)<p class="lead rise rise-2 mt-6">{{ $post->excerpt }}</p>@endif
        </div>

        @if ($post->coverUrl())
            <figure class="rise rise-3 mx-auto mt-10 max-w-5xl overflow-hidden rounded-[var(--ilm-radius-lg)] bg-surface-alt bg-cover" @if ($post->cover_placeholder) style="background-image:url('{{ $post->cover_placeholder }}')" @endif>
                <img src="{{ $post->coverUrl(1200) }}" srcset="{{ $post->coverSrcset() }}" sizes="(min-width:1024px) 64rem, 100vw"
                     width="{{ $post->cover_width }}" height="{{ $post->cover_height }}" alt="{{ $post->cover_alt }}" class="h-auto w-full" fetchpriority="high" decoding="async">
            </figure>
        @endif

        <div class="legal-prose mx-auto mt-10">{!! $post->bodyHtml() !!}</div>

        <div class="mx-auto mt-12 grid max-w-[68ch] gap-4 border-t border-line pt-8 sm:flex sm:items-center sm:justify-between">
            <a href="{{ url($entity->publicPath()).'#contact' }}" class="btn btn-primary">{{ $settings->text('blog.cta') }}<x-ui.icon name="arrow" class="nudge" /></a>
            <x-ui.share :url="$post->publicUrl()" :title="$post->title" label="Partager l’article" />
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="section container-page border-t border-line" aria-labelledby="related-title">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="related-title" class="section-title">{{ $settings->text('blog.related') }}</h2>
                <a href="{{ route('posts.index', $entity->slug) }}" class="link">{{ $settings->text('blog.all') }}</a>
            </div>
            <div class="work-grid mt-10">
                @foreach ($related as $item)
                    @include('partials.post-card', ['post' => $item, 'headingLevel' => 3])
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
