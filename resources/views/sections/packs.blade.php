@php
    $l = (array) $settings->get('packs_section', []);
@endphp
<section id="packs" class="container-page scroll-mt-20 py-14" aria-labelledby="packs-title">
    @include('sections.heading', ['id' => 'packs-title', 'label' => $l['label'] ?? null, 'title' => $l['title'] ?? '', 'accent' => $l['title_accent'] ?? null])
    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($packs as $pack)
            <li @class(['pack-card', 'pack-card--featured' => $pack->is_featured])>
                @if ($pack->is_featured && ! empty($l['featured']))
                    <p class="badge self-start">{{ $l['featured'] }}</p>
                @endif
                <h3 class="text-2xl font-bold">
                    <a href="{{ url($entity->slug.'/packs/'.$pack->slug) }}" class="stretched">{{ $pack->name }}</a>
                </h3>
                @if ($pack->tagline)<p class="text-muted">{{ $pack->tagline }}</p>@endif
                <p class="text-xl font-bold tabular-nums">{{ $pack->price ? \App\Support\Money::fcfa($pack->price) : ($l['price_on_quote'] ?? '') }}</p>
                <dl class="mt-auto grid gap-1 text-sm">
                    @if ($pack->delivery_label)<div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['delivery'] ?? '' }}</dt><dd class="font-medium">{{ $pack->delivery_label }}</dd></div>@endif
                    @if ($pack->logo_proposals)<div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['logos'] ?? '' }}</dt><dd class="font-medium">{{ $pack->logo_proposals }} {{ $l['logos_unit'] ?? '' }}</dd></div>@endif
                    <div class="flex justify-between gap-2"><dt class="text-muted">{{ $l['revisions'] ?? '' }}</dt><dd class="font-medium">{{ $pack->revisions_included }}</dd></div>
                </dl>
                <span class="btn-pill relative z-10 mt-2 self-start" aria-hidden="true">{{ $l['details'] ?? '' }}<span class="btn-pill__icon"><svg viewBox="0 0 20 20" class="size-4" fill="currentColor"><path d="M11 4l6 6-6 6-1.4-1.4L13.2 11H3V9h10.2L9.6 5.4z"/></svg></span></span>
            </li>
        @endforeach
    </ul>
</section>
