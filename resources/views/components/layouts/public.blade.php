@props(['entity', 'settings', 'entities', 'portal', 'title' => null, 'description' => null, 'canonical' => null])
@php
    $seoTitle = $title ?? $settings->get('seo.title', $entity->name);
    $seoDescription = $description ?? $settings->get('seo.description', $settings->get('signature'));
    $tokens = $settings->themeTokens();
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $seoTitle }}</title>
    @if ($seoDescription)
        <meta name="description" content="{{ $seoDescription }}">
    @endif
    <link rel="canonical" href="{{ $canonical ?? url($entity->publicPath()) }}">
    <meta name="theme-color" content="#0b1220">
    <link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/poppins-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
    <style>html:root{@foreach ($tokens as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface text-ink antialiased">
    <a href="#contenu" class="skip-link">{{ $settings->get('labels.skip_link', 'Aller au contenu') }}</a>

    @include('partials.header')

    <main id="contenu" tabindex="-1">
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
    @include('partials.busy-forms')
</body>
</html>
