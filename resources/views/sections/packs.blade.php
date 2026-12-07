@php
    $l = (array) $settings->get('packs_section', []);
    // One group per category (owner: packs of different domains are never mixed); packs without a category come last.
    $groups = $packs->groupBy(fn ($pack) => $pack->pack_category_id ?? 0)
        ->sortBy(fn ($group, $key) => $key === 0 ? PHP_INT_MAX : ($group->first()->category->sort_order ?? 0));
    $grouped = $groups->count() > 1 || $groups->keys()->first() !== 0;
@endphp
<section id="packs" class="section container-page scroll-mt-20" aria-labelledby="packs-title">
    @include('sections.heading', ['id' => 'packs-title', 'label' => $l['label'] ?? null, 'title' => $l['title'] ?? '', 'accent' => $l['title_accent'] ?? null, 'lead' => $l['lead'] ?? null])

    @if ($groups->count() > 1)
        <nav class="filter-bar mt-10" aria-label="Catégories de packs">
            @foreach ($groups as $key => $group)
                <a href="#packs-{{ $group->first()->category->slug ?? 'autres' }}" class="filter-chip">{{ $group->first()->category->name ?? ($l['other'] ?? 'Autres packs') }}</a>
            @endforeach
        </nav>
    @endif

    @foreach ($groups as $key => $group)
        @php $category = $group->first()->category; @endphp
        <div @if ($grouped) id="packs-{{ $category->slug ?? 'autres' }}" @endif class="{{ $grouped ? ($loop->first ? 'mt-12' : 'mt-20').' scroll-mt-24' : '' }}">
            @if ($grouped)
                <div class="flex flex-col gap-2 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
                    <h3 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $category->name ?? ($l['other'] ?? 'Autres packs') }}</h3>
                    @if ($category?->tagline)<p class="max-w-md text-muted sm:text-right">{{ $category->tagline }}</p>@endif
                </div>
            @endif
            {{-- Comparison columns rather than identical cards: the eye reads the progression. --}}
            <ol class="{{ $grouped ? 'mt-10' : 'mt-14' }} grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($group->values() as $i => $pack)
                    <li @class(['reveal group', 'pack-col', 'pack-col--featured' => $pack->is_featured])>
                        @include('partials.offer-cover', ['offer' => $pack, 'sizes' => '(min-width:1024px) 25vw, (min-width:640px) 50vw, 100vw'])
                        <div class="flex items-center justify-between">
                            <span @class(['index text-sm', '!text-accent' => $pack->is_featured])>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            @if ($pack->is_featured && ! empty($l['featured']))<span class="status bg-accent text-accent-contrast">{{ $l['featured'] }}</span>@endif
                        </div>
                        <h4 class="text-2xl font-bold tracking-tight">
                            <a href="{{ $pack->publicUrl() }}" class="stretched">{{ $pack->name }}</a>
                        </h4>
                        @if ($pack->tagline)<p @class(['sm:min-h-12', 'text-muted' => ! $pack->is_featured, 'text-white/70' => $pack->is_featured])>{{ $pack->tagline }}</p>@endif
                        <p class="text-lg font-semibold tabular-nums">{{ $pack->price ? \App\Support\Money::fcfa($pack->price) : ($l['price_on_quote'] ?? '') }}</p>
                        <dl @class(['mt-auto grid gap-2 border-t pt-4 text-sm', 'border-line' => ! $pack->is_featured, 'border-white/15' => $pack->is_featured])>
                            @if ($pack->volume_label)<div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['volume'] ?? 'Volume' }}</dt><dd class="text-right font-medium">{{ $pack->volume_label }}</dd></div>@endif
                            @if ($pack->delivery_label)<div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['delivery'] ?? '' }}</dt><dd class="font-medium">{{ $pack->delivery_label }}</dd></div>@endif
                            @if ($pack->logo_proposals)<div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['logos'] ?? '' }}</dt><dd class="font-medium">{{ $pack->logo_proposals }} {{ $l['logos_unit'] ?? '' }}</dd></div>@endif
                            <div class="flex justify-between gap-2"><dt @class(['text-muted' => ! $pack->is_featured, 'text-white/60' => $pack->is_featured])>{{ $l['revisions'] ?? '' }}</dt><dd class="font-medium">{{ $pack->revisions_included }}</dd></div>
                        </dl>
                        <span @class(['arrow-link text-sm', '!text-white' => $pack->is_featured])>{{ $l['details'] ?? '' }}<x-ui.icon name="arrow" /></span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endforeach
</section>
