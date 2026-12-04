<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal">
    @include('partials.hero')

    @if ($entity->is_portal)
        <section class="container-page py-12" aria-labelledby="entities-title">
            <h2 id="entities-title" class="section-title">{{ $settings->get('sections.entities_title', 'Nos entités') }}</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($entities->where('is_portal', false) as $card)
                    @php $cardSettings = new \App\Support\EntitySettings($card); @endphp
                    <li class="entity-card" style="--card-accent: {{ $cardSettings->themeTokens()['--ilm-primary'] ?? 'currentColor' }}">
                        <h3 class="text-xl font-bold">
                            <a href="{{ url($card->publicPath()) }}" class="tap stretched">{{ $card->name }}</a>
                        </h3>
                        @if ($summary = $cardSettings->get('summary'))
                            <p class="mt-2 text-muted">{{ $summary }}</p>
                        @endif
                        @if ($card->status === \App\Enums\EntityStatus::ComingSoon)
                            <p class="badge mt-3">{{ $settings->get('labels.coming_soon', 'Bientôt') }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (isset($packs) && $packs->isNotEmpty())
        @include('sections.packs')
    @endif

    @if ($settings->get('services'))
        @include('sections.services')
    @endif

    @if ($ai = $settings->get('sections.ai'))
        <section class="bg-surface-alt" aria-labelledby="ai-title">
            <div class="container-page py-12">
                <h2 id="ai-title" class="section-title">{{ $ai['title'] ?? '' }}</h2>
                <p class="mt-3 max-w-2xl text-lg">{{ $ai['text'] ?? '' }}</p>
            </div>
        </section>
    @endif
</x-layouts.public>
