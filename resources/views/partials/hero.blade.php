@php
    $heroCta = $settings->get('hero.cta');
    $heroSecondary = $settings->get('hero.secondary_cta');
    $heroStyle = $settings->get('hero.background');
    $stats = $stats ?? [];
    $heroImage = $settings->get('hero.image');
    $heroMobileImage = $settings->get('hero.mobile_image');
    $hasPhoto = filled($heroImage) || filled($heroMobileImage);
@endphp
<section @class(['hero', 'hero--photo' => $hasPhoto, 'hero--aurora' => ! $hasPhoto && $heroStyle === 'aurora']) aria-labelledby="hero-title">
    @if ($hasPhoto)
        {{-- D049: a photo set by the team, with its own framing on phones. --}}
        <picture class="hero-photo">
            @if (filled($heroMobileImage) && filled($heroImage))<source media="(max-width: 639px)" srcset="{{ $heroMobileImage }}">@endif
            <img src="{{ $heroImage ?: $heroMobileImage }}" alt="{{ $settings->get('hero.image_alt', '') }}" fetchpriority="high" decoding="async">
        </picture>
        @if (filled($heroVideo = $settings->get('hero.video')) && filled($heroImage))
            {{-- D051: a light looping video over the photo, loaded only on wide screens, without data saving or reduced motion. --}}
            <video class="hero-photo hero-video" data-src="{{ $heroVideo }}" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1" hidden></video>
            <div class="hero-veil" hidden></div>
            <script>
                (() => {
                    const veil = document.currentScript.previousElementSibling;
                    const video = veil.previousElementSibling;
                    if (! matchMedia('(min-width: 64rem) and (prefers-reduced-motion: no-preference)').matches || navigator.connection?.saveData) return;
                    video.src = video.dataset.src;
                    video.addEventListener('playing', () => { video.hidden = false; veil.hidden = false; }, { once: true });
                    video.play().catch(() => {});
                })();
            </script>
        @endif
    @endif
    <div class="container-page grid w-full gap-12 pt-16 pb-20 md:pt-24 md:pb-28 lg:grid-cols-12 lg:items-end">
        <div @class(['lg:col-span-8' => $stats, 'lg:col-span-12' => ! $stats])>
            <p class="eyebrow rise text-white/70">{{ $entity->is_portal ? $settings->get('labels.group_switcher', 'Groupe ILMAAN') : $entity->name }}</p>
            @if ($entity->is_portal && ($arabic = $settings->get('hero.arabic_name')))
                <p class="font-arabic mt-4 text-2xl text-accent" lang="ar" dir="rtl">{{ $arabic }}</p>
            @endif
            <h1 id="hero-title" class="hero-title rise rise-1 mt-6">
                @if ($mobileTitle = $settings->get('hero.mobile_title'))
                    <span class="sm:hidden">{{ $mobileTitle }}</span>
                    <span class="hidden sm:inline">{{ $settings->get('hero.title', $entity->name) }}</span>
                @else
                    {{ $settings->get('hero.title', $entity->name) }}
                @endif
            </h1>
            @if ($text = $settings->get('hero.text'))
                <p class="rise rise-2 mt-6 max-w-2xl text-lg leading-relaxed text-white/75 sm:text-xl">{{ $text }}</p>
            @endif
            @if ((is_array($heroCta) && filled($heroCta['label'] ?? null)) || (is_array($heroSecondary) && filled($heroSecondary['label'] ?? null)))
                <div class="rise rise-3 mt-10 flex flex-wrap gap-3">
                    @if (is_array($heroCta) && filled($heroCta['label'] ?? null))
                        <a href="{{ $heroCta['url'] ?? '#' }}" class="btn btn-inverse btn-lg">{{ $heroCta['label'] }}<x-ui.icon name="arrow" class="nudge" /></a>
                    @endif
                    @if (is_array($heroSecondary) && filled($heroSecondary['label'] ?? null))
                        <a href="{{ $heroSecondary['url'] ?? '#' }}" class="btn btn-ghost-inverse btn-lg">{{ $heroSecondary['label'] }}</a>
                    @endif
                </div>
            @endif
        </div>
        @if ($stats)
            <dl class="rise rise-3 grid grid-cols-2 gap-y-6 lg:col-span-4 lg:grid-cols-1">
                @foreach ($stats as $label => $value)
                    <div class="stat"><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
