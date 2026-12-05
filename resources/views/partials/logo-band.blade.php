{{--
    CDC 6.5: client and partner logos. Only published logos with the brand's display consent.
    Six logos or more scroll (paused on hover, focus or with the button); fewer stay a still row.
--}}
@php
    $band = (array) $settings->get('logo_band', []);
    $logos = ! empty($band['enabled']) && ! $entity->is_portal ? \App\Models\LogoBandItem::shownOn($entity) : collect();
    $groups = ! empty($band['split_by_type'])
        ? $logos->groupBy(fn ($logo) => $logo->type->value)->sortBy(fn ($items, $type) => array_search($type, array_column(\App\Enums\LogoType::cases(), 'value'), true))
        : ($logos->isNotEmpty() ? collect([\App\Enums\LogoType::Client->value => $logos]) : collect());
@endphp
@foreach ($groups as $type => $items)
    @php
        $title = (((array) ($band['titles'] ?? []))[$type] ?? null) ?: \App\Enums\LogoType::from($type)->defaultTitle();
        $moving = $items->count() >= 6;
    @endphp
    <section @class(['logo-band container-page', 'logo-band--mono' => ! empty($band['grayscale'])]) aria-labelledby="logos-{{ $type }}">
        <h2 id="logos-{{ $type }}" class="logo-band-title">{{ $title }}</h2>
        @if ($moving)
            <div class="logo-marquee" data-marquee style="--logo-duration: {{ max(20, $items->count() * 4) }}s">
                <div class="logo-marquee-track">
                    @foreach ([false, true] as $copy)
                        <ul class="logo-list"@if ($copy) aria-hidden="true"@endif>
                            @foreach ($items as $logo)
                                @include('partials.logo-band-item', ['logo' => $logo, 'copy' => $copy])
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            </div>
            <button type="button" class="logo-marquee-toggle" data-marquee-toggle aria-pressed="false">
                <span data-label-pause>Mettre en pause</span><span data-label-play hidden>Relancer le défilement</span>
            </button>
        @else
            <ul class="logo-list logo-grid">
                @foreach ($items as $logo)
                    @include('partials.logo-band-item', ['logo' => $logo, 'copy' => false])
                @endforeach
            </ul>
        @endif
    </section>
@endforeach
@if ($groups->contains(fn ($items) => $items->count() >= 6))
    @once
        @push('scripts')
            <script>
                document.addEventListener('click', (event) => {
                    const button = event.target.closest('[data-marquee-toggle]');
                    if (! button) return;
                    const marquee = button.previousElementSibling;
                    const paused = marquee.classList.toggle('is-paused');
                    button.setAttribute('aria-pressed', String(paused));
                    button.querySelector('[data-label-pause]').hidden = paused;
                    button.querySelector('[data-label-play]').hidden = ! paused;
                });
            </script>
        @endpush
    @endonce
@endif
