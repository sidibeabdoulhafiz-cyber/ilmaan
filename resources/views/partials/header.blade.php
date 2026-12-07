@php
    $cta = $settings->get('header.cta');
    $menu = \App\Support\MenuAudience::filter($settings->list('header.menu'), auth('web')->user());
    $logoText = $settings->get('header.logo_text', $entity->name);
    $accountUrl = auth('web')->check() ? route('client.dashboard') : route('login');
    $accountLabel = $settings->get('labels.account', 'Espace client');
    $groupLabel = $settings->get('labels.group_switcher', 'Groupe ILMAAN');
    // The entity switcher only lists what is not already in sight: not the current entity (the logo links to it),
    // not what the menu already links to. A single entity left is a plain link, not a one-item drop-down.
    $menuPaths = collect($menu)->map(fn ($item): string => '/'.trim((string) parse_url((string) ($item['url'] ?? ''), PHP_URL_PATH), '/'))->all();
    $switcher = $entities->reject(fn ($other): bool => $other->is($entity) || in_array('/'.trim($other->publicPath(), '/'), $menuPaths, true))->values();
    $showSwitcher = $switcher->count() > 1;
    $extraEntity = $switcher->count() === 1 ? $switcher->first() : null;
    // Written like the menu next to it ("Company", not "ILMAAN Company" beside "Creative").
    // CDC 2.1: a scheduled news badge, e.g. « Session Academy ouverte » shown on the Creative site.
    $badge = ($announcements ?? collect())->get(\App\Enums\AnnouncementKind::HeaderBadge->value);
    $extraLabel = $extraEntity ? (\Illuminate\Support\Str::after($extraEntity->name, \Illuminate\Support\Str::before($logoText, ' ').' ') ?: $extraEntity->name) : null;
@endphp
<header class="site-header">
    <div class="container-page flex min-h-[4.25rem] items-center gap-3 sm:gap-6">
        <a href="{{ url($entity->publicPath()) }}" class="flex min-h-12 shrink-0 items-center gap-2.5" aria-label="{{ $entity->name }} — {{ $settings->get('labels.home', 'Accueil') }}">
            @if ($logo = $settings->get('header.logo'))
                <picture>
                    @if ($settings->get('theme.dark_mode') === 'auto' && ($logoDark = $settings->get('header.logo_dark')))<source media="(prefers-color-scheme: dark)" srcset="{{ $logoDark }}">@endif
                    <img src="{{ $logo }}" alt="" width="36" height="36" class="h-9 w-auto">
                </picture>
            @endif
            <span class="leading-none">
                <span class="block text-[0.95rem] font-bold tracking-tight">{{ \Illuminate\Support\Str::before($logoText, ' ') ?: $logoText }}</span>
                @if (str_contains($logoText, ' '))
                    <span class="block text-xs font-medium text-muted">{{ \Illuminate\Support\Str::after($logoText, ' ') }}</span>
                @endif
            </span>
        </a>

        @if ($badge)
            @php $badgeHref = $badge->buttonHref(); @endphp
            <div class="flex min-w-0 flex-1 xl:flex-none {{ match ($badge->device) { 'mobile' => 'sm:hidden', 'desktop' => 'max-sm:hidden', default => '' } }}" data-ann="{{ $badge->memoryKey() }}"
                 data-frequency="{{ \App\Support\Announcements::isPreview(request()) ? 'preview' : 'always' }}" data-ann-signal="{{ route('announcements.signal', $badge) }}">
                <a href="{{ $badgeHref ?? '#' }}" @class(['news-badge', 'news-badge--'.$badge->tone]) @if ($badge->text) title="{{ $badge->text }}" @endif>
                    <span class="news-dot" aria-hidden="true"></span><span class="truncate">{{ $badge->title }}</span>
                </a>
            </div>
        @endif

        @if ($menu)
            <nav class="hidden xl:block" aria-label="{{ $settings->get('labels.main_menu', 'Menu principal') }}">
                <ul class="flex items-center">
                    @foreach ($menu as $item)
                        <li><a href="{{ $item['url'] ?? '#' }}" class="nav-link" @if (request()->is(ltrim($item['url'] ?? '', '/'))) aria-current="page" @endif>{{ $item['label'] ?? '' }}</a></li>
                    @endforeach
                    @if ($extraEntity)
                        <li><a href="{{ url($extraEntity->publicPath()) }}" class="nav-link">{{ $extraLabel }}</a></li>
                    @endif
                </ul>
            </nav>
        @endif

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            @if ($showSwitcher)
            <details class="relative hidden xl:block" data-menu>
                <summary class="nav-link cursor-pointer list-none gap-1.5">{{ $groupLabel }}<svg aria-hidden="true" viewBox="0 0 20 20" class="size-4" fill="currentColor"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4z"/></svg></summary>
                <div class="menu-panel">
                    <p class="px-3 pt-2 pb-1 text-xs font-semibold tracking-[0.14em] text-muted uppercase">{{ $settings->get('labels.our_entities', 'Nos entités') }}</p>
                    <ul class="grid">
                        @foreach ($switcher as $other)
                            <li><a href="{{ url($other->publicPath()) }}" class="menu-link">{{ $other->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </details>
            @endif
            <a href="{{ $accountUrl }}" class="nav-link hidden sm:inline-flex">{{ $accountLabel }}</a>
            @if (is_array($cta) && filled($cta['label'] ?? null))
                <a href="{{ $cta['url'] ?? '#' }}" class="btn btn-primary btn-sm hidden sm:inline-flex">{{ $cta['label'] }}<x-ui.icon name="arrow" class="nudge" /></a>
            @endif
            <button type="button" class="btn btn-ghost btn-sm -mr-2 xl:hidden" aria-controls="mobile-menu" aria-expanded="false" data-open-menu>
                <span class="sr-only">Ouvrir le menu</span><x-ui.icon name="menu" class="size-6" />
            </button>
        </div>
    </div>
</header>

{{-- Mobile: full-screen sheet with large targets, not a shrunken desktop menu. --}}
<div id="mobile-menu" class="mobile-sheet" hidden role="dialog" aria-modal="true" aria-label="{{ $settings->get('labels.main_menu', 'Menu principal') }}">
    <div class="container-page flex min-h-[4.25rem] items-center justify-between">
        <span class="font-bold">{{ $logoText }}</span>
        <button type="button" class="btn btn-ghost btn-sm -mr-2" data-close-menu><span class="sr-only">Fermer le menu</span><x-ui.icon name="close" class="size-6" /></button>
    </div>
    <nav class="container-page flex-1 overflow-y-auto pt-4 pb-8">
        <ul>
            @foreach ($menu as $item)
                <li><a href="{{ $item['url'] ?? '#' }}" class="sheet-link" data-close-menu>{{ $item['label'] ?? '' }}<x-ui.icon name="arrow" class="size-5 text-muted" /></a></li>
            @endforeach
            @if ($extraEntity)
                <li><a href="{{ url($extraEntity->publicPath()) }}" class="sheet-link">{{ $extraLabel }}<x-ui.icon name="arrow" class="size-5 text-muted" /></a></li>
            @endif
            <li><a href="{{ $accountUrl }}" class="sheet-link">{{ $accountLabel }}<x-ui.icon name="arrow" class="size-5 text-muted" /></a></li>
        </ul>
        @if ($showSwitcher)
            <p class="mt-8 text-xs font-semibold tracking-[0.14em] text-muted uppercase">{{ $settings->get('labels.our_entities', 'Nos entités') }}</p>
            <ul class="mt-2 grid gap-1">
                @foreach ($switcher as $other)
                    <li><a href="{{ url($other->publicPath()) }}" class="menu-link px-0 text-base">{{ $other->name }}</a></li>
                @endforeach
            </ul>
        @endif
    </nav>
    @if (is_array($cta) && filled($cta['label'] ?? null))
        <div class="container-page border-t border-line py-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
            <a href="{{ $cta['url'] ?? '#' }}" class="btn btn-primary btn-lg w-full">{{ $cta['label'] }}<x-ui.icon name="arrow" class="nudge" /></a>
        </div>
    @endif
</div>
<script>
    (() => {
        const sheet = document.getElementById('mobile-menu');
        const opener = document.querySelector('[data-open-menu]');
        const setOpen = (open) => {
            sheet.hidden = !open; opener.setAttribute('aria-expanded', String(open));
            document.documentElement.style.overflow = open ? 'hidden' : '';
            (open ? sheet.querySelector('[data-close-menu]') : opener).focus();
        };
        opener.addEventListener('click', () => setOpen(true));
        sheet.querySelectorAll('[data-close-menu]').forEach((el) => el.addEventListener('click', () => setOpen(false)));
        addEventListener('keydown', (e) => { if (e.key === 'Escape' && !sheet.hidden) setOpen(false); });
        // Close the desktop group menu on outside click.
        addEventListener('click', (e) => document.querySelectorAll('details[data-menu][open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; }));
    })();
</script>
