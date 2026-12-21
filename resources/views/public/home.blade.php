@php
    // Hero facts, only from real data (never invented figures).
    $stats = [];
    $packCategoryCount = isset($packs) ? $packs->pluck('pack_category_id')->unique()->count() : 0;
    if (isset($packs) && $packs->isNotEmpty() && $packCategoryCount > 1) {
        $stats[(string) ($settings->get('packs_section.label') ?: 'Packs')] = $packs->count().' packs dans '.$packCategoryCount.' domaines';
    } elseif (isset($packs) && $packs->isNotEmpty()) {
        $stats[(string) ($settings->get('packs_section.label') ?: 'Packs')] = $packs->count().' niveaux, de '.$packs->first()->name.' à '.$packs->last()->name;
        $delays = $packs->pluck('delivery_label')->filter();
        if ($delays->count() > 1) {
            $stats[(string) ($settings->get('packs_section.delivery') ?: 'Délai')] = $delays->first().' → '.$delays->last();
        }
    }
    if ($services = (array) $settings->get('services.items', [])) {
        $stats[(string) ($settings->get('services.label') ?: 'Services')] = count($services).' expertises';
    }
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal">
    @include('partials.hero', ['stats' => $stats])
    @if ($settings->get('logo_band.position') === 'after_hero')
        @include('partials.logo-band')
    @endif

    @if ($entity->is_portal)
        <section class="section container-page" aria-labelledby="entities-title">
            @include('sections.heading', ['id' => 'entities-title', 'label' => $settings->get('labels.our_entities', 'Nos entités'), 'title' => $settings->get('sections.entities_title', 'Nos entités'), 'accent' => $settings->get('sections.entities_accent'), 'lead' => $settings->get('sections.entities_lead')])
            <ol class="mt-14 border-b border-line">
                @foreach ($entities->where('is_portal', false)->values() as $i => $card)
                    @php $cardSettings = new \App\Support\EntitySettings($card); @endphp
                    @php $cardPhoto = $cardSettings->get('hero.image') ?: $cardSettings->get('hero.mobile_image'); @endphp
                    <li @class(['index-row reveal group sm:px-3', 'index-row--photo' => filled($cardPhoto)])>
                        <span class="index text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        @if (filled($cardPhoto))
                            <span class="index-thumb"><img src="{{ $cardPhoto }}" alt="{{ $cardSettings->get('hero.image_alt', '') }}" loading="lazy" decoding="async"></span>
                        @endif
                        <div>
                            <h3 class="flex flex-wrap items-center gap-3 text-2xl font-bold tracking-tight sm:text-3xl">
                                <a href="{{ url($card->publicPath()) }}" class="stretched">{{ $card->name }}</a>
                                @if ($card->status === \App\Enums\EntityStatus::ComingSoon)
                                    <span class="badge badge-dot">{{ $settings->get('labels.coming_soon', 'Bientôt') }}</span>
                                @endif
                            </h3>
                            @if ($summary = $cardSettings->get('summary'))
                                <p class="mt-2 max-w-2xl text-muted">{{ $summary }}</p>
                            @endif
                        </div>
                        <span class="hidden size-12 self-center place-items-center rounded-full border border-line transition-colors duration-200 group-hover:border-ink group-hover:bg-ink group-hover:text-surface sm:grid" aria-hidden="true"><x-ui.icon name="arrow-up-right" class="size-5" /></span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if (isset($packs) && $packs->isNotEmpty())
        @include('sections.packs')
    @endif

    @if (isset($courses) && $courses->isNotEmpty())
        @include('sections.courses')
    @elseif (str_contains((string) $settings->get('hero.cta.url'), '#formations'))
        {{-- The hero button and the menu lead here: the anchor never points to nothing. --}}
        @include('sections.courses-empty')
    @endif

    @if (isset($spaces) && $spaces->isNotEmpty())
        @include('sections.spaces')
    @endif

    @if (isset($products) && $products->isNotEmpty())
        @include('sections.products')
    @endif

    @if ($settings->get('services'))
        @include('sections.services')
    @endif

    @if (isset($portfolioItems) && $portfolioItems->isNotEmpty())
        @include('sections.portfolio')
        @include('partials.portfolio-seen')
    @endif

    @if (isset($posts) && $posts->isNotEmpty())
        @include('sections.posts')
    @endif

    @if ($ai = $settings->get('sections.ai'))
        <section class="section container-page" aria-labelledby="ai-title">
            <div class="grid gap-8 border-t border-ink pt-10 lg:grid-cols-12">
                <h2 id="ai-title" class="section-title lg:col-span-5">{{ $ai['title'] ?? '' }}</h2>
                <p class="text-xl leading-relaxed text-ink-soft lg:col-span-6 lg:col-start-7 sm:text-2xl sm:leading-snug">{{ $ai['text'] ?? '' }}</p>
            </div>
        </section>
    @endif

    @if ($settings->get('logo_band.position') !== 'after_hero')
        @include('partials.logo-band')
    @endif

    @if (isset($testimonials) && $testimonials->isNotEmpty())
        @include('sections.testimonials')
    @endif

    @include('sections.faq')

    @include('sections.contact')
</x-layouts.public>
