{{-- CDC 6: shown instead of an entity's site (or of a closed page) during maintenance, with the team's message (D057). --}}
@php
    $contacts = (array) $settings->get('contacts', []);
    $whatsapp = preg_replace('/[^0-9]/', '', (string) ($contacts['whatsapp'] ?? ''));
    $message = $settings->get('maintenance.message') ?: 'Nous améliorons notre site. Revenez dans quelques heures, ou écrivez-nous.';
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $entity->name }} — en maintenance</title>
    <style>html:root{@foreach ($settings->themeTokens() as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="hero hero--aurora grid min-h-full place-items-center text-white">
    <main class="container-page max-w-2xl py-16">
        <p class="eyebrow text-white/70">{{ $entity->name }}</p>
        <h1 class="hero-title mt-6">{{ $settings->get('maintenance.title') ?: 'Nous revenons très vite.' }}</h1>
        <p class="mt-6 text-lg leading-relaxed whitespace-pre-line text-white/80 sm:text-xl">{{ $message }}</p>
        <div class="mt-10 flex flex-wrap gap-3">
            @if ($whatsapp !== '')
                <a href="https://wa.me/{{ $whatsapp }}" class="btn btn-inverse btn-lg">{{ $settings->get('labels.whatsapp', 'Écrire sur WhatsApp') }}<x-ui.icon name="arrow" class="nudge" /></a>
            @endif
            @if (! empty($contacts['email']))
                <a href="mailto:{{ $contacts['email'] }}" class="btn btn-ghost-inverse btn-lg" title="{{ $contacts['email'] }}">{{ $settings->get('labels.email', 'Écrire un e-mail') }}</a>
            @endif
        </div>
    </main>
</body>
</html>
