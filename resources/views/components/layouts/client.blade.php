@props(['title' => null, 'active' => '/espace'])
@php
    $entity = app(\App\Support\CurrentEntity::class)->portal();
    $settings = new \App\Support\EntitySettings($entity);
    $account = $settings->get('labels.account', 'Espace client');
    $icons = ['/espace' => 'home', '/espace/projets' => 'layers', '/espace/briefs' => 'brief', '/espace/factures' => 'wallet', '/espace/profil' => 'user', '/espace/formations' => 'layers'];
    $user = auth('web')->user();
    $nav = \App\Support\MenuAudience::filter($settings->list('client.nav'), $user);
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title ? $title.' — '.$account : $account }}</title>
    {{ $head ?? '' }}
    @include('partials.pwa-head')
    <link rel="preload" href="/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
    <style>html:root{@foreach ($settings->themeTokens() as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface-alt text-ink antialiased">
    <a href="#contenu" class="skip-link">{{ $settings->get('labels.skip_link', 'Aller au contenu') }}</a>
    <div class="md:grid md:min-h-dvh md:grid-cols-[16rem_1fr]">
        {{-- Desktop: persistent side navigation. Mobile: bottom bar (thumb reach). --}}
        <aside class="hidden border-r border-line bg-surface md:flex md:flex-col">
            <a href="{{ url('/') }}" class="flex min-h-[4.25rem] items-center gap-2.5 px-6">
                <span class="leading-none"><span class="block text-[0.95rem] font-bold">{{ $settings->get('header.logo_text', $entity->name) }}</span><span class="block text-xs text-muted">{{ $account }}</span></span>
            </a>
            <nav class="side-nav grid gap-1 px-3 pt-4" aria-label="{{ $account }}">
                @foreach ($nav as $item)
                    <a href="{{ $item['url'] ?? '#' }}" @if (($item['url'] ?? '') === $active) aria-current="page" @endif>
                        <x-ui.icon :name="$item['icon'] ?? $icons[$item['url'] ?? ''] ?? 'arrow'" />{{ $item['label'] ?? '' }}
                    </a>
                @endforeach
            </nav>
            <div class="mt-auto border-t border-line p-4">
                @if ($user)<p class="truncate px-3 text-sm font-semibold">{{ $user->name }}</p><p class="truncate px-3 text-xs text-muted">{{ $user->email }}</p>@endif
                <form method="POST" action="{{ route('logout') }}" class="side-nav mt-2">@csrf<button class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-ink-soft hover:bg-ink/5 hover:text-ink"><x-ui.icon name="logout" class="size-5" />{{ __('auth_ui.logout') }}</button></form>
            </div>
        </aside>

        <div class="min-w-0 pb-24 md:pb-0">
            <header class="sticky top-0 z-30 border-b border-line bg-surface/90 backdrop-blur-md md:hidden">
                <div class="flex min-h-14 items-center justify-between px-5">
                    <a href="{{ url('/') }}" class="flex items-center gap-2"><span class="font-bold">{{ $account }}</span></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm -mr-2" aria-label="{{ __('auth_ui.logout') }}"><x-ui.icon name="logout" class="size-5" /></button></form>
                </div>
            </header>
            <main id="contenu" class="mx-auto grid w-full max-w-4xl gap-5 px-5 py-6 sm:px-8 md:py-10">
                @if (session('status'))
                    <p role="status" class="alert alert-success rise"><x-ui.icon name="check" class="size-5 shrink-0" />{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <div role="alert" class="alert alert-danger rise"><x-ui.icon name="alert" class="size-5 shrink-0" /><div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div></div>
                @endif
                {{ $slot }}
                @if (session('push_offer'))
                    @include('partials.push-offer')
                @endif
            </main>
        </div>
    </div>
    <nav class="bottom-nav" aria-label="{{ $account }}">
        <ul class="flex">
            @foreach ($nav as $item)
                <li class="flex flex-1"><a href="{{ $item['url'] ?? '#' }}" @if (($item['url'] ?? '') === $active) aria-current="page" @endif><x-ui.icon :name="$item['icon'] ?? $icons[$item['url'] ?? ''] ?? 'arrow'" />{{ $item['label'] ?? '' }}</a></li>
            @endforeach
        </ul>
    </nav>
    @include('partials.busy-forms')
</body>
</html>
