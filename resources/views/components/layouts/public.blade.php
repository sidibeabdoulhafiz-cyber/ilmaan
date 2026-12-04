@props(['entity', 'settings', 'entities', 'portal', 'title' => null])
@php
    $seoTitle = $title ?? $settings->get('seo.title', $entity->name);
    $seoDescription = $settings->get('seo.description', $settings->get('signature'));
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
    <link rel="canonical" href="{{ url($entity->publicPath()) }}">
    <meta name="theme-color" content="{{ $tokens['--ilm-primary'] ?? '#ffffff' }}">
    <style>html:root{@foreach ($tokens as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface text-ink antialiased">
    <a href="#contenu" class="skip-link">{{ $settings->get('labels.skip_link', 'Aller au contenu') }}</a>

    @include('partials.header')

    <main id="contenu" tabindex="-1">
        {{ $slot }}
    </main>

    @include('partials.footer')
</body>
</html>
