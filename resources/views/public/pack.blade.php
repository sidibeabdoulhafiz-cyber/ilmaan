@php
    $l = (array) $settings->get('packs_section', []);
    $offer = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $pack->name,
        'description' => $pack->tagline,
        'provider' => ['@type' => 'Organization', 'name' => $entity->name, 'url' => url($entity->publicPath())],
    ];
    if ($pack->price) {
        $offer['offers'] = ['@type' => 'Offer', 'price' => (string) $pack->price, 'priceCurrency' => 'XOF'];
    }
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="$pack->name.' — '.$entity->name">
    <script type="application/ld+json">{!! json_encode($offer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section class="hero hero--aurora" aria-labelledby="pack-title">
        <div class="container-page py-12">
            <nav aria-label="Fil d’Ariane" class="text-sm opacity-90"><a href="{{ url($entity->publicPath()) }}" class="tap footer-link">{{ $entity->name }}</a> / <a href="{{ url($entity->slug.'#packs') }}" class="tap footer-link">{{ $l['label'] ?? '' }}</a></nav>
            <h1 id="pack-title" class="hero-title">{{ $pack->name }}</h1>
            @if ($pack->tagline)<p class="mt-3 text-lg">{{ $pack->tagline }}</p>@endif
            <p class="mt-4 text-2xl font-bold tabular-nums">{{ $pack->price ? \App\Support\Money::fcfa($pack->price) : ($l['price_on_quote'] ?? '') }}</p>
        </div>
    </section>
    <section class="container-page grid gap-8 py-12 md:grid-cols-2">
        <div>
            @if ($pack->description)<p class="text-lg">{{ $pack->description }}</p>@endif
            @if ($pack->features)
                <ul class="mt-4 grid gap-2">
                    @foreach ($pack->features as $feature)<li class="flex gap-2"><span aria-hidden="true" class="text-accent">✓</span>{{ $feature }}</li>@endforeach
                </ul>
            @endif
        </div>
        <dl class="card grid gap-2">
            @if ($pack->delivery_label)<div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['delivery'] ?? '' }}</dt><dd class="font-medium">{{ $pack->delivery_label }}</dd></div>@endif
            @if ($pack->logo_proposals)<div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['logos'] ?? '' }}</dt><dd class="font-medium">{{ $pack->logo_proposals }} {{ $l['logos_unit'] ?? '' }}</dd></div>@endif
            <div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['revisions'] ?? '' }}</dt><dd class="font-medium">{{ $pack->revisions_included }}</dd></div>
            @foreach ($pack->options as $option)
                <div class="flex justify-between gap-2"><dt class="text-muted">{{ $option->name }}</dt><dd class="font-medium">{{ \App\Support\Money::fcfa($option->price) }}</dd></div>
            @endforeach
            <a href="{{ url($entity->slug.'/brief?pack='.$pack->slug) }}" class="btn-pill mt-4 self-start">{{ $l['cta'] ?? '' }}<span class="btn-pill__icon" aria-hidden="true"><svg viewBox="0 0 20 20" class="size-4" fill="currentColor"><path d="M11 4l6 6-6 6-1.4-1.4L13.2 11H3V9h10.2L9.6 5.4z"/></svg></span></a>
        </dl>
    </section>
</x-layouts.public>
