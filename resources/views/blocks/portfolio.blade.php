@if ($portfolioItems->isNotEmpty())
    @include('sections.portfolio', ['portfolioItems' => $portfolioItems->take((int) ($data['count'] ?? 6))])
    @include('partials.portfolio-seen')
@endif
