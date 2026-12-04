@props(['title' => null, 'active' => '/espace'])
@php
    $entity = app(\App\Support\CurrentEntity::class)->portal();
    $settings = new \App\Support\EntitySettings($entity);
    $nav = $settings->list('client.nav');
    $account = $settings->get('labels.account', 'Espace client');
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' — '.$account : $account }}</title>
    {{ $head ?? '' }}
    <style>html:root{@foreach ($settings->themeTokens() as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface-alt pb-24 text-ink antialiased">
    <a href="#contenu" class="skip-link">{{ $settings->get('labels.skip_link', 'Aller au contenu') }}</a>
    <header class="site-header">
        <div class="container-page flex min-h-16 items-center justify-between">
            <a href="{{ url('/') }}" class="tap font-display font-bold text-primary">{{ $settings->get('header.logo_text', $entity->name) }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">{{ __('auth_ui.logout') }}</button></form>
        </div>
    </header>
    <main id="contenu" class="container-page grid gap-4 py-6">
        @if (session('status'))
            <p role="status" class="card border-primary/30 font-semibold">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="card border-red-700/40 text-red-800">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        {{ $slot }}
    </main>
    <nav class="bottom-nav" aria-label="{{ $account }}">
        <ul class="container-page flex">
            @foreach ($nav as $item)
                <li class="flex flex-1"><a href="{{ $item['url'] ?? '#' }}" @if (($item['url'] ?? '') === $active) aria-current="page" @endif>{{ $item['label'] ?? '' }}</a></li>
            @endforeach
        </ul>
    </nav>
</body>
</html>
