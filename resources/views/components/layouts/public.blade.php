@props([
    'entity', 'settings', 'entities', 'portal', 'title' => null, 'description' => null, 'canonical' => null,
    'image' => null, 'robots' => null, 'ogType' => 'website', 'breadcrumbs' => [],
])
@php
    // CDC 5: per-page tags with generated defaults (entity settings are editable in the admin).
    $seoTitle = $title ?? $settings->get('seo.title', $entity->name);
    // Each page its own description: the page's, else the entity's (SEO field, then its hero text), the group signature last.
    $seoDescription = $description ?: ($settings->get('seo.description') ?: ($settings->get('hero.text') ?: $settings->get('signature')));
    $seoDescription = $seoDescription ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $seoDescription))), 160) : null;
    $seoCanonical = $canonical ?? url($entity->publicPath());
    $seoImage = \App\Support\StructuredData::absolute($image) ?? \App\Support\StructuredData::absolute($settings->get('seo.share_image'));
    // No picture uploaded: the one drawn in the entity's colours (Q40), so every shared link shows a large image.
    $generatedImage = $seoImage === null;
    $seoImage ??= route('share-image', $entity->slug);
    $graph = \App\Support\StructuredData::graph($entity, $settings, $portal, $entities, $breadcrumbs);
    $tokens = $settings->themeTokens();
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full" @if ($settings->get('theme.dark_mode') === 'auto') data-dark @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $seoTitle }}</title>
    @if ($seoDescription)
        <meta name="description" content="{{ $seoDescription }}">
    @endif
    @if ($robots)
        <meta name="robots" content="{{ $robots }}">
    @endif
    <link rel="canonical" href="{{ $seoCanonical }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $entity->name }}">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:title" content="{{ $seoTitle }}">
    @if ($seoDescription)
        <meta property="og:description" content="{{ $seoDescription }}">
    @endif
    <meta property="og:url" content="{{ $seoCanonical }}">
    @if ($seoImage)
        <meta property="og:image" content="{{ $seoImage }}">
        @if ($generatedImage)
            <meta property="og:image:width" content="{{ \App\Support\ShareImage::WIDTH }}">
            <meta property="og:image:height" content="{{ \App\Support\ShareImage::HEIGHT }}">
            <meta property="og:image:type" content="image/png">
        @endif
        <meta property="og:image:alt" content="{{ $entity->name }}">
    @endif
    <meta name="twitter:card" content="{{ $seoImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    @if ($seoDescription)
        <meta name="twitter:description" content="{{ $seoDescription }}">
    @endif
    @if ($seoImage)
        <meta name="twitter:image" content="{{ $seoImage }}">
    @endif
    <script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <meta name="theme-color" content="#0b1220">
    <link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/poppins-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
    <style>html:root{@foreach ($tokens as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css'])
    @if ($favicon = $settings->get('header.favicon'))
        <link rel="icon" type="image/png" href="{{ $favicon }}">
    @endif
    @include('partials.pwa-head')
</head>
<body class="min-h-full bg-surface text-ink antialiased">
    <a href="#contenu" class="skip-link">{{ $settings->get('labels.skip_link', 'Aller au contenu') }}</a>

    @php $announcements = \App\Support\Announcements::for($entity, request()); @endphp
    @include('partials.announcements', ['place' => 'top'])
    @include('partials.header')

    <main id="contenu" tabindex="-1">
        @include('partials.announcements', ['place' => 'hero'])
        {{ $slot }}
    </main>

    @include('partials.footer')

    <script>
        // Header hairline once the page scrolls; progressive reveal of sections (content stays visible without JS).
        (() => {
            const header = document.querySelector('.site-header');
            const onScroll = () => header && header.toggleAttribute('data-scrolled', window.scrollY > 8);
            addEventListener('scroll', onScroll, { passive: true }); onScroll();
            const items = document.querySelectorAll('.reveal');
            if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) {
                items.forEach((el) => el.classList.add('is-visible')); return;
            }
            const io = new IntersectionObserver((entries) => entries.forEach((e) => {
                if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
            }), { rootMargin: '0px 0px -8% 0px' });
            items.forEach((el) => io.observe(el));
        })();
    </script>
    @include('partials.announcements', ['place' => 'end'])
    @include('partials.busy-forms')
    @stack('scripts')
</body>
</html>
