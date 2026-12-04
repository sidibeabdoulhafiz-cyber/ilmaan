@php $heroCta = $settings->get('hero.cta'); @endphp
@php $heroStyle = $settings->get('hero.background'); @endphp
<section @class(['hero', 'hero--aurora' => $heroStyle === 'aurora']) aria-labelledby="hero-title">
    <div class="container-page py-12 md:py-20">
        @if ($entity->is_portal && ($arabic = $settings->get('hero.arabic_name')))
            <p class="font-arabic text-2xl text-accent" lang="ar" dir="rtl">{{ $arabic }}</p>
        @endif
        <h1 id="hero-title" class="hero-title">
            @if ($mobileTitle = $settings->get('hero.mobile_title'))
                <span class="sm:hidden">{{ $mobileTitle }}</span>
                <span class="hidden sm:inline">{{ $settings->get('hero.title', $entity->name) }}</span>
            @else
                {{ $settings->get('hero.title', $entity->name) }}
            @endif
        </h1>
        @if ($text = $settings->get('hero.text'))
            <p class="mt-4 max-w-2xl text-lg opacity-90">{{ $text }}</p>
        @endif
        @if (is_array($heroCta) && filled($heroCta['label'] ?? null))
            <p class="mt-8"><a href="{{ $heroCta['url'] ?? '#' }}" class="btn btn-accent btn-lg">{{ $heroCta['label'] }}</a></p>
        @endif
    </div>
</section>
