{{--
    CDC 6: announcements of one place ('top', 'hero' or 'end'). Pages and audience are filtered on the server;
    device by CSS; frequency and the remembered close in the browser (an announcement shown "once" starts hidden).
--}}
@php
    $kinds = match ($place) {
        'top' => [\App\Enums\AnnouncementKind::TopBar],
        'hero' => [\App\Enums\AnnouncementKind::HeroBanner],
        default => [\App\Enums\AnnouncementKind::Popup, \App\Enums\AnnouncementKind::BottomBar],
    };
    $isPreview = \App\Support\Announcements::isPreview(request());
@endphp
@foreach ($kinds as $kind)
    @if ($announcement = $announcements->get($kind->value))
        @php
            $device = $kind === \App\Enums\AnnouncementKind::BottomBar ? 'sm:hidden' : match ($announcement->device) { 'mobile' => 'sm:hidden', 'desktop' => 'max-sm:hidden', default => '' };
            $href = $announcement->buttonHref();
            $endsAt = $announcement->countdown && $announcement->ends_at?->isFuture() ? $announcement->ends_at : null;
            $memory = ['data-ann' => $announcement->memoryKey(), 'data-frequency' => $isPreview ? 'preview' : $announcement->frequency, 'data-ann-signal' => route('announcements.signal', $announcement)];
            $hiddenFirst = ! $isPreview && $announcement->frequency !== 'always';
            $countdown = $endsAt ? '<span class="ann-countdown" data-countdown="'.$endsAt->toIso8601String().'" aria-label="Fin de l’offre">'.e(\App\Support\Countdown::text($endsAt)).'</span>' : '';
        @endphp
        @switch($kind)
            @case(\App\Enums\AnnouncementKind::TopBar)
                <div class="ann-bar ann--{{ $announcement->tone }} {{ $device }}" @foreach ($memory as $k => $v) {{ $k }}="{{ $v }}" @endforeach @if ($hiddenFirst) hidden @endif>
                    <div class="container-page flex min-h-10 items-center justify-center gap-x-3 gap-y-1 py-2 text-center flex-wrap">
                        <span class="size-1.5 rounded-full bg-current opacity-70" aria-hidden="true"></span>
                        <span class="font-medium">{{ $announcement->title }}@if ($announcement->text) <span class="opacity-80">— {{ $announcement->text }}</span>@endif</span>
                        {!! $countdown !!}
                        @if ($href)<a href="{{ $href }}" class="ann-link">{{ $announcement->button_label ?: 'En savoir plus' }}<x-ui.icon name="arrow" class="size-3.5" /></a>@endif
                    </div>
                </div>
                @break
            @case(\App\Enums\AnnouncementKind::HeroBanner)
                <div class="container-page pt-4 {{ $device }}" @foreach ($memory as $k => $v) {{ $k }}="{{ $v }}" @endforeach @if ($hiddenFirst) hidden @endif>
                    <aside class="ann-banner ann--{{ $announcement->tone }}" aria-label="{{ $announcement->title }}">
                        @if ($announcement->imageUrl())<img src="{{ $announcement->imageUrl() }}" alt="" width="96" height="96" class="hidden size-20 shrink-0 rounded-[var(--ilm-radius)] object-cover sm:block" loading="lazy">@endif
                        <div class="min-w-0 flex-1">
                            <p class="font-bold">{{ $announcement->title }}</p>
                            @if ($announcement->text)<p class="mt-1 text-sm opacity-85">{{ $announcement->text }}</p>@endif
                            @if ($countdown)<p class="mt-2 text-sm">{!! $countdown !!}</p>@endif
                        </div>
                        @if ($href)<a href="{{ $href }}" class="btn ann-button shrink-0">{{ $announcement->button_label ?: 'En savoir plus' }}</a>@endif
                        <button type="button" class="ann-close" data-ann-close aria-label="Fermer l’annonce"><x-ui.icon name="close" class="size-4" /></button>
                    </aside>
                </div>
                @break
            @case(\App\Enums\AnnouncementKind::Popup)
                <dialog class="ann-popup" data-device="{{ $announcement->device }}" aria-labelledby="ann-title-{{ $announcement->id }}" @foreach ($memory as $k => $v) {{ $k }}="{{ $v }}" @endforeach data-ann-popup>
                    @if ($announcement->imageUrl())<img src="{{ $announcement->imageUrl() }}" alt="" width="640" height="360" class="aspect-video w-full object-cover" loading="lazy">@endif
                    <div class="ann--{{ $announcement->tone }} grid gap-3 p-6">
                        <p id="ann-title-{{ $announcement->id }}" class="pr-8 text-2xl font-bold tracking-tight">{{ $announcement->title }}</p>
                        @if ($announcement->text)<p class="opacity-85">{{ $announcement->text }}</p>@endif
                        @if ($countdown)<p>{!! $countdown !!}</p>@endif
                        @if ($announcement->coupon)<p class="text-sm">Code <span class="font-bold tracking-wide">{{ $announcement->coupon->code }}</span>, appliqué automatiquement.</p>@endif
                        @if ($href)<a href="{{ $href }}" class="btn ann-button mt-2 w-full">{{ $announcement->button_label ?: 'En savoir plus' }}</a>@endif
                    </div>
                    <form method="dialog"><button class="ann-close ann-close--popup" data-ann-close aria-label="Fermer"><x-ui.icon name="close" class="size-4" /></button></form>
                </dialog>
                @break
            @case(\App\Enums\AnnouncementKind::BottomBar)
                <div class="ann-bottom ann--{{ $announcement->tone }} {{ $device }}" @foreach ($memory as $k => $v) {{ $k }}="{{ $v }}" @endforeach @if ($hiddenFirst) hidden @endif>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold">{{ $announcement->title }}</p>
                        @if ($countdown)<p class="text-xs">{!! $countdown !!}</p>@elseif ($announcement->text)<p class="truncate text-xs opacity-85">{{ $announcement->text }}</p>@endif
                    </div>
                    @if ($href)<a href="{{ $href }}" class="btn ann-button btn-sm shrink-0">{{ $announcement->button_label ?: 'Voir' }}</a>@endif
                    <button type="button" class="ann-close" data-ann-close aria-label="Fermer l’annonce"><x-ui.icon name="close" class="size-4" /></button>
                </div>
                @break
        @endswitch
    @endif
@endforeach
@if ($place === 'end' && $announcements->isNotEmpty())
    <script>
        (() => {
            const today = new Date().toISOString().slice(0, 10);
            const seen = (el) => {
                const key = el.dataset.ann;
                switch (el.dataset.frequency) {
                    case 'preview': return false;
                    case 'once': return localStorage.getItem(key) !== null;
                    case 'daily': return localStorage.getItem(key) === today;
                    case 'session': return sessionStorage.getItem(key) !== null;
                    default: return sessionStorage.getItem(key + ':closed') !== null;
                }
            };
            // CDC 18 A/B tests: count what was really shown and clicked (never in a staff preview).
            const signal = (el, event) => {
                if (el.dataset.frequency === 'preview') return;
                const body = new FormData();
                body.append('event', event);
                navigator.sendBeacon ? navigator.sendBeacon(el.dataset.annSignal, body) : fetch(el.dataset.annSignal, { method: 'POST', body, keepalive: true });
            };
            const remember = (el) => {
                const key = el.dataset.ann;
                if (el.dataset.frequency === 'once') localStorage.setItem(key, '1');
                if (el.dataset.frequency === 'daily') localStorage.setItem(key, today);
                if (el.dataset.frequency === 'session') sessionStorage.setItem(key, '1');
            };
            document.querySelectorAll('[data-ann]').forEach((el) => {
                if (seen(el)) { el.hidden = true; return; }
                if (el.matches('[data-ann-popup]')) {
                    const wide = matchMedia('(min-width: 40rem)').matches;
                    if ((el.dataset.device === 'mobile' && wide) || (el.dataset.device === 'desktop' && ! wide)) return;
                    setTimeout(() => { if (! seen(el)) { el.showModal(); remember(el); signal(el, 'view'); } }, el.dataset.frequency === 'preview' ? 300 : 2500);
                    el.addEventListener('close', () => sessionStorage.setItem(el.dataset.ann + ':closed', '1'));
                    el.addEventListener('click', (event) => { if (event.target === el) el.close(); });
                    return;
                }
                el.hidden = false;
                remember(el);
                if (getComputedStyle(el).display !== 'none') signal(el, 'view');
            });
            document.addEventListener('click', (event) => {
                const link = event.target.closest('[data-ann] a[href]');
                if (link) signal(link.closest('[data-ann]'), 'click');
                const button = event.target.closest('[data-ann-close]');
                const box = button?.closest('[data-ann]');
                if (! box || box.matches('[data-ann-popup]')) return;
                sessionStorage.setItem(box.dataset.ann + ':closed', '1');
                box.hidden = true;
            });
            const pad = (n) => String(n).padStart(2, '0');
            const tick = () => document.querySelectorAll('[data-countdown]').forEach((el) => {
                let s = Math.max(0, Math.floor((new Date(el.dataset.countdown) - Date.now()) / 1000));
                const d = Math.floor(s / 86400); s %= 86400;
                const h = Math.floor(s / 3600); s %= 3600;
                el.textContent = (d ? d + ' j ' : '') + pad(h) + ' h ' + pad(Math.floor(s / 60)) + ' min ' + pad(s % 60) + ' s';
            });
            if (document.querySelector('[data-countdown]')) { tick(); setInterval(tick, 1000); }
        })();
    </script>
@endif
