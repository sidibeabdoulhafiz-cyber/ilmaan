@php
    $badge = $settings->get('header.badge');
    $badgeVisible = is_array($badge) && filled($badge['text'] ?? null)
        && (empty($badge['starts_at']) || now()->gte($badge['starts_at']))
        && (empty($badge['ends_at']) || now()->lte($badge['ends_at']));
    $cta = $settings->get('header.cta');
@endphp
<header class="site-header">
    <div class="container-page flex min-h-16 items-center gap-3">
        <a href="{{ url($entity->publicPath()) }}" class="tap flex items-center gap-2 font-display text-lg font-bold text-primary" aria-label="{{ $entity->name }} — {{ $settings->get('labels.home', 'Accueil') }}">
            @if ($logo = $settings->get('header.logo'))
                <img src="{{ $logo }}" alt="" width="40" height="40" class="h-10 w-auto">
            @endif
            <span>{{ $settings->get('header.logo_text', $entity->name) }}</span>
        </a>

        @if ($badgeVisible)
            <a href="{{ $badge['url'] ?? '#' }}" class="badge hidden sm:inline-flex">{{ $badge['text'] }}</a>
        @endif

        <nav class="ml-auto hidden md:block" aria-label="{{ $settings->get('labels.main_menu', 'Menu principal') }}">
            <ul class="flex items-center gap-1">
                @foreach ($settings->list('header.menu') as $item)
                    <li><a href="{{ $item['url'] ?? '#' }}" class="tap nav-link">{{ $item['label'] ?? '' }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="ml-auto flex items-center gap-2 md:ml-2">
            @if (is_array($cta) && filled($cta['label'] ?? null))
                <a href="{{ $cta['url'] ?? '#' }}" class="btn btn-primary hidden sm:inline-flex">{{ $cta['label'] }}</a>
            @endif
            <a href="{{ auth('web')->check() ? route('client.dashboard') : route('login') }}" class="btn btn-ghost">{{ $settings->get('labels.account', 'Espace client') }}</a>

            <details class="relative">
                <summary class="btn btn-ghost list-none" aria-label="{{ $settings->get('labels.group_switcher', 'Groupe ILMAAN') }}">
                    <span class="hidden sm:inline">{{ $settings->get('labels.group_switcher', 'Groupe ILMAAN') }}</span>
                    <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="currentColor"><path d="M3 5h14v2H3zm0 4h14v2H3zm0 4h14v2H3z"/></svg>
                </summary>
                <div class="menu-panel">
                    <ul class="grid gap-1">
                        @foreach ($settings->list('header.menu') as $item)
                            <li class="md:hidden"><a href="{{ $item['url'] ?? '#' }}" class="tap menu-link">{{ $item['label'] ?? '' }}</a></li>
                        @endforeach
                        @foreach ($entities as $other)
                            <li><a href="{{ url($other->publicPath()) }}" class="tap menu-link" @if ($other->is($entity)) aria-current="page" @endif>{{ $other->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </details>
        </div>
    </div>
    @if ($badgeVisible)
        <div class="container-page pb-2 sm:hidden"><a href="{{ $badge['url'] ?? '#' }}" class="badge">{{ $badge['text'] }}</a></div>
    @endif
</header>
