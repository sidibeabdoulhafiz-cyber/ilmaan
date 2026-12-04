@php $l = (array) $settings->get('packs_section', []); @endphp
<section id="packs" class="section container-page scroll-mt-20" aria-labelledby="packs-title">
    @include('sections.heading', ['id' => 'packs-title', 'label' => $l['label'] ?? null, 'title' => $l['title'] ?? '', 'accent' => $l['title_accent'] ?? null, 'lead' => $l['lead'] ?? null])
    {{-- Comparison columns rather than four identical cards: the eye reads the progression. --}}
    <ol class="mt-14 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($packs as $i => $pack)
            <li @class(['reveal group', 'pack-col', 'pack-col--featured' => $pack->is_featured])>
                <div class="flex items-center justify-between">
                    <span @class(['index text-sm', '!text-accent' => $pack->is_featured])>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    @if ($pack->is_featured && ! empty($l['featured']))<span class="status bg-accent text-accent-contrast">{{ $l['featured'] }}</span>@endif
                </div>
                <h3 class="text-2xl font-bold tracking-tight">
                    <a href="{{ url($entity->slug.'/packs/'.$pack->slug) }}" class="stretched">{{ $pack->name }}</a>
                </h3>
                @if ($pack->tagline)<p @class(['sm:min-h-12', 'text-muted' => ! $pack->is_featured, 'text-white/70' => $pack->is_featured])>{{ $pack->tagline }}</p>@endif
                <p class="text-lg font-semibold tabular-nums">{{ $pack->price ? \App\Support\Money::fcfa($pack->price) : ($l['price_on_quote'] ?? '') }}</p>
                <dl @class(['mt-auto grid gap-2 border-t pt-4 text-sm', 'border-line' => ! $pack->is_featured, 'border-white/15' => $pack->is_featured])>
                    @if ($pack->delivery_label)<div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['delivery'] ?? '' }}</dt><dd class="font-medium">{{ $pack->delivery_label }}</dd></div>@endif
                    @if ($pack->logo_proposals)<div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['logos'] ?? '' }}</dt><dd class="font-medium">{{ $pack->logo_proposals }} {{ $l['logos_unit'] ?? '' }}</dd></div>@endif
                    <div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['revisions'] ?? '' }}</dt><dd class="font-medium">{{ $pack->revisions_included }}</dd></div>
                </dl>
                <span @class(['arrow-link text-sm', '!text-white' => $pack->is_featured])>{{ $l['details'] ?? '' }}<x-ui.icon name="arrow" /></span>
            </li>
        @endforeach
    </ol>
</section>
