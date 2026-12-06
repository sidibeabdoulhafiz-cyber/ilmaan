@php
    $p = (array) $settings->get('portfolio', []);
    $ratio = preg_match('#^\d{1,2}/\d{1,2}$#', (string) ($p['cover_ratio'] ?? '')) ? str_replace('/', ' / ', $p['cover_ratio']) : '4 / 3';
    $base = url($entity->slug.'/portfolio');
    $link = fn (array $q) => $base.(($q = array_filter($q)) ? '?'.http_build_query($q) : '');
    $type = $filters['type'] ?? null;
    $sector = $filters['secteur'] ?? null;
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="($p['title'] ?? 'Portfolio').' — '.$entity->name" :description="($p['lead'] ?? null) ?: ($p['title'] ?? 'Réalisations').(preg_match('/^[aeiouyhâéèêîôû]/iu', $entity->name) ? ' d’' : ' de ').$entity->name.($items->isNotEmpty() ? ' : '.$items->take(3)->pluck('title')->join(', ').'.' : '.')" :canonical="$base"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$p['label'] ?? 'Portfolio', $base]]">
    <section class="section container-page" aria-labelledby="portfolio-title" style="--cover-ratio: {{ $ratio }}">
        <div class="grid gap-6 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-7">
                <p class="eyebrow rise">{{ $p['label'] ?? 'Portfolio' }}</p>
                <h1 id="portfolio-title" class="section-title rise rise-1 mt-4">{{ $p['title'] ?? 'Nos réalisations' }}</h1>
                <x-ui.share class="rise rise-2 mt-6 inline-block" :url="$base" :title="($p['title'] ?? 'Nos réalisations').' — '.$entity->name" label="Partager le portfolio" />
            </div>
            @if (! empty($p['lead']))<p class="lead rise rise-2 lg:col-span-5">{{ $p['lead'] }}</p>@endif
        </div>

        @if ($categories->count() > 1 || $sectors->count() > 1)
            <nav class="mt-10 grid gap-3" aria-label="Filtrer les réalisations">
                @if ($categories->count() > 1)
                    <div class="filter-bar">
                        <a href="{{ $link(['secteur' => $sector]) }}" class="filter-chip" aria-current="{{ $type ? 'false' : 'true' }}">{{ $settings->text('portfolio.all_types') }}</a>
                        @foreach ($categories as $category)
                            <a href="{{ $link(['type' => $category, 'secteur' => $sector]) }}" class="filter-chip" aria-current="{{ $type === $category ? 'true' : 'false' }}">{{ $category }}</a>
                        @endforeach
                    </div>
                @endif
                @if ($sectors->count() > 1)
                    <div class="filter-bar">
                        <a href="{{ $link(['type' => $type]) }}" class="filter-chip" aria-current="{{ $sector ? 'false' : 'true' }}">{{ $settings->text('portfolio.all_sectors') }}</a>
                        @foreach ($sectors as $item)
                            <a href="{{ $link(['type' => $type, 'secteur' => $item]) }}" class="filter-chip" aria-current="{{ $sector === $item ? 'true' : 'false' }}">{{ $item }}</a>
                        @endforeach
                    </div>
                @endif
            </nav>
        @endif

        <div class="mt-12">
            @if ($items->isNotEmpty())
                <div class="work-grid">
                    @foreach ($items as $item)
                        @include('partials.portfolio-card', ['item' => $item, 'eager' => $loop->index < 3, 'headingLevel' => 2])
                    @endforeach
                </div>
            @elseif ($type || $sector)
                <div class="empty-state">
                    <p>{{ $settings->text('portfolio.no_match') }}</p>
                    <a href="{{ $base }}" class="link">{{ $settings->text('portfolio.see_all') }}</a>
                </div>
            @else
                <div class="empty-state">
                    <p>{{ $p['empty'] ?? 'Nos réalisations arrivent bientôt.' }}</p>
                    <a href="{{ url($entity->slug.'/brief') }}" class="btn btn-primary mt-2">{{ $settings->text('portfolio.start_brief') }}<x-ui.icon name="arrow" class="nudge" /></a>
                </div>
            @endif
        </div>
    </section>
    @include('partials.logo-band')
    @include('sections.contact')
    @include('partials.portfolio-seen')
</x-layouts.public>
