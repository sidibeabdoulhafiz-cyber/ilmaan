@php
    $l = (array) $settings->get('packs_section', []);
    // A description for every pack: its own SEO text, else its promise, else what it contains and its price.
    $packDescription = $pack->seo_description ?: ($pack->tagline ?: trim('Pack '.$pack->name.($pack->category ? ' · '.$pack->category->name : '')
        .($pack->price ? ', '.\App\Support\Money::fcfa($pack->price) : '').($pack->volume_label ? ', '.$pack->volume_label : '').' : '
        .collect((array) $pack->features)->take(3)->join(', ').'.'));
    $offer = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $pack->name,
        'description' => $packDescription,
        'provider' => ['@type' => 'Organization', 'name' => $entity->name, 'url' => url($entity->publicPath())],
    ];
    if ($pack->coverUrl()) {
        $offer['image'] = \App\Support\StructuredData::absolute($pack->coverUrl(2000));
    }
    if ($pack->price) {
        $offer['offers'] = ['@type' => 'Offer', 'price' => (string) $pack->price, 'priceCurrency' => 'XOF'];
    }
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$pack->seo_title ?: $pack->name.($pack->category ? ' · '.$pack->category->name : '').' — '.$entity->name" :description="$packDescription" :canonical="$pack->publicUrl()" :image="$pack->coverUrl(1200)"
    :breadcrumbs="array_values(array_filter([[$entity->name, url($entity->publicPath())], $pack->category ? [$pack->category->name, url($entity->slug.'#packs-'.$pack->category->slug)] : null, [$pack->name, $pack->publicUrl()]]))">
    <script type="application/ld+json">{!! json_encode($offer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section @class(['hero', 'hero--photo' => $pack->coverUrl(), 'hero--aurora' => ! $pack->coverUrl()]) aria-labelledby="pack-title">
        @if ($pack->coverUrl())@include('partials.hero-photo', ['model' => $pack])@endif
        <div class="container-page grid w-full gap-10 pt-14 pb-16 md:pt-20 md:pb-24 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <nav aria-label="Fil d’Ariane" class="rise flex flex-wrap items-center gap-2 text-sm text-white/60">
                    <a href="{{ url($entity->publicPath()) }}" class="hover:text-white">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                    <a href="{{ url($entity->slug.'#packs') }}" class="hover:text-white">{{ $l['label'] ?? '' }}</a>
                    @if ($pack->category)<span aria-hidden="true">/</span><a href="{{ url($entity->slug.'#packs-'.$pack->category->slug) }}" class="hover:text-white">{{ $pack->category->name }}</a>@endif
                </nav>
                <h1 id="pack-title" class="hero-title rise rise-1 mt-6">{{ $pack->name }}</h1>
                @if ($pack->tagline)<p class="rise rise-2 mt-5 max-w-2xl text-xl text-white/75">{{ $pack->tagline }}</p>@endif
            </div>
            <div class="rise rise-3 lg:col-span-4">
                <p class="text-sm text-white/60">{{ $pack->price ? 'Tarif' : '' }}</p>
                <p class="text-3xl font-bold tabular-nums">{{ $pack->price ? \App\Support\Money::fcfa($pack->price) : ($l['price_on_quote'] ?? '') }}</p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ url($entity->slug.'/brief?pack='.$pack->slug) }}" class="btn btn-inverse btn-lg w-full sm:w-auto">{{ $l['cta'] ?? '' }}<x-ui.icon name="arrow" class="nudge" /></a>
                    <x-ui.share :url="$pack->publicUrl()" :title="'Pack '.$pack->name.' — '.$entity->name" :text="$packDescription" tone="dark" />
                </div>
            </div>
        </div>
    </section>
    <section class="section container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @if ($pack->description)<p class="text-xl leading-relaxed text-ink-soft">{{ $pack->description }}</p>@endif
            @if ($pack->features)
                <ul class="mt-8 grid gap-3">
                    @foreach ($pack->features as $feature)<li class="flex gap-3 border-t border-line pt-3"><x-ui.icon name="check" class="mt-1 size-5 shrink-0 text-accent-text" />{{ $feature }}</li>@endforeach
                </ul>
            @endif
        </div>
        <dl class="grid content-start gap-0 lg:col-span-4 lg:col-start-9">
            @if ($pack->volume_label)<div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $l['volume'] ?? 'Volume' }}</dt><dd class="text-right font-semibold">{{ $pack->volume_label }}</dd></div>@endif
            @if ($pack->delivery_label)<div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $l['delivery'] ?? '' }}</dt><dd class="font-semibold">{{ $pack->delivery_label }}</dd></div>@endif
            @if ($pack->logo_proposals)<div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $l['logos'] ?? '' }}</dt><dd class="font-semibold">{{ $pack->logo_proposals }} {{ $l['logos_unit'] ?? '' }}</dd></div>@endif
            <div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $l['revisions'] ?? '' }}</dt><dd class="font-semibold">{{ $pack->revisions_included }}</dd></div>
            @foreach ($pack->options as $option)
                <div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $option->name }}</dt><dd class="font-semibold tabular-nums">{{ \App\Support\Money::fcfa($option->price) }}</dd></div>
            @endforeach
        </dl>
    </section>
    @include('sections.contact')
</x-layouts.public>
