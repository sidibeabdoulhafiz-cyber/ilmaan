@php
    $base = route('posts.index', $entity->slug);
    $title = $settings->text('blog.title');
    $lead = $settings->text('blog.lead');
    $canonical = $posts->currentPage() > 1 ? $posts->url($posts->currentPage()) : $base;
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$title.' — '.$entity->name.($posts->currentPage() > 1 ? ' (page '.$posts->currentPage().')' : '')"
    :description="$lead ?: $title.(preg_match('/^[aeiouyhâéèêîôû]/iu', $entity->name) ? ' d’' : ' de ').$entity->name.($posts->isNotEmpty() ? ' : '.$posts->take(3)->pluck('title')->join(', ').'.' : '.')"
    :canonical="$canonical"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$settings->text('blog.label'), $base]]">
    <section class="section container-page" aria-labelledby="blog-title">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-7">
                <p class="eyebrow rise">{{ $settings->text('blog.label') }}</p>
                <h1 id="blog-title" class="section-title rise rise-1 mt-4">{{ $title }}</h1>
            </div>
            @if ($lead)<p class="lead rise rise-2 lg:col-span-5">{{ $lead }}</p>@endif
        </div>

        <div class="mt-12">
            @if ($posts->isNotEmpty())
                <div class="work-grid">
                    @foreach ($posts as $post)
                        @include('partials.post-card', ['post' => $post, 'eager' => $loop->index < 3, 'headingLevel' => 2])
                    @endforeach
                </div>
                @if ($posts->hasPages())
                    <nav class="mt-12 flex items-center justify-between gap-4" aria-label="Pages">
                        @if ($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" class="btn btn-outline" rel="prev"><x-ui.icon name="arrow-left" />Plus récents</a>@else<span></span>@endif
                        <span class="text-sm text-muted tabular-nums">{{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
                        @if ($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" class="btn btn-outline" rel="next">Plus anciens<x-ui.icon name="arrow" /></a>@else<span></span>@endif
                    </nav>
                @endif
            @else
                <div class="empty-state"><p>{{ $settings->text('blog.empty') }}</p></div>
            @endif
        </div>
    </section>
</x-layouts.public>
