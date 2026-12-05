@php
    $p = (array) $settings->get('portfolio', []);
    $ratio = preg_match('#^\d{1,2}/\d{1,2}$#', (string) ($p['cover_ratio'] ?? '')) ? str_replace('/', ' / ', $p['cover_ratio']) : '4 / 3';
@endphp
<section class="section container-page" id="portfolio" aria-labelledby="portfolio-title" style="--cover-ratio: {{ $ratio }}">
    @include('sections.heading', ['id' => 'portfolio-title', 'label' => $p['label'] ?? 'Portfolio', 'title' => $p['title'] ?? 'Nos réalisations', 'lead' => $p['lead'] ?? null])
    <div class="work-grid reveal mt-12">
        @foreach ($portfolioItems as $item)@include('partials.portfolio-card', ['item' => $item])@endforeach
    </div>
    <a href="{{ url($entity->slug.'/portfolio') }}" class="arrow-link mt-10">{{ $settings->text('portfolio.home_link') }}<x-ui.icon name="arrow" class="nudge" /></a>
</section>
