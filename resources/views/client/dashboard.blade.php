@php $nav = $settings->list('client.nav'); @endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $settings->get('labels.account', 'Espace client') }}</title>
    <style>html:root{@foreach ($settings->themeTokens() as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-surface-alt pb-24 text-ink antialiased">
    <header class="site-header">
        <div class="container-page flex min-h-16 items-center justify-between">
            <a href="{{ url('/') }}" class="tap font-display font-bold text-primary">{{ $settings->get('header.logo_text', $entity->name) }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost">{{ __('auth_ui.logout') }}</button></form>
        </div>
    </header>
    <main id="contenu" class="container-page grid gap-4 py-6">
        <h1 class="text-2xl font-bold">{{ __('auth_ui.hello', ['name' => $user->name]) }}</h1>
        <section class="card" aria-labelledby="next-action">
            <h2 id="next-action" class="font-semibold">{{ $settings->get('client.next_action_title', 'Votre prochaine action') }}</h2>
            <p class="mt-2 text-muted">{{ $settings->get('client.empty_text', 'Aucune action en attente pour le moment.') }}</p>
        </section>
    </main>
    <nav class="bottom-nav" aria-label="{{ $settings->get('labels.account', 'Espace client') }}">
        <ul class="container-page flex">
            @foreach ($nav as $item)
                <li class="flex flex-1"><a href="{{ $item['url'] ?? '#' }}" @if (($item['url'] ?? '') === '/espace') aria-current="page" @endif>{{ $item['label'] ?? '' }}</a></li>
            @endforeach
        </ul>
    </nav>
</body>
</html>
