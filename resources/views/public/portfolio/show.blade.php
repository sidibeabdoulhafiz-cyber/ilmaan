@php
    use App\Enums\AlbumLayout;
    $p = (array) $settings->get('portfolio', []);
    $ratio = preg_match('#^\d{1,2}/\d{1,2}$#', (string) ($p['cover_ratio'] ?? '')) ? str_replace('/', ' / ', $p['cover_ratio']) : '4 / 3';
    $work = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $item->title,
        'url' => $item->publicUrl(),
        'description' => $item->mission,
        'image' => $item->cover ? url($item->cover->url(1200)) : null,
        'dateCreated' => $item->realised_on?->toDateString(),
        'genre' => $item->category,
        'about' => $item->sector,
        'keywords' => $item->tags ? implode(', ', $item->tags) : null,
        'creator' => ['@type' => 'Organization', 'name' => $entity->name, 'url' => url($entity->publicPath())],
    ]);
    $lightbox = $item->albums->where('layout', '!=', AlbumLayout::BeforeAfter)->flatMap->images->values();
    $index = $lightbox->pluck('id')->flip();
    $lightboxData = $lightbox->map(fn ($i) => ['src' => $i->url(2000), 'srcset' => $i->srcset(), 'alt' => $i->alt, 'caption' => $i->caption])->values()->all();
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$item->seo_title ?: $item->title.' — '.($p['label'] ?? 'Portfolio').' '.$entity->name"
    :description="$item->seo_description ?: \Illuminate\Support\Str::limit((string) $item->mission, 155)" :canonical="$item->publicUrl()"
    :image="$item->cover?->url(1200)" og-type="article"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$p['label'] ?? 'Portfolio', url($entity->slug.'/portfolio')], [$item->title, $item->publicUrl()]]">
    <script type="application/ld+json">{!! json_encode($work, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <article data-portfolio-current="{{ $item->id }}">
        <header class="container-page grid gap-8 pt-10 pb-10 md:pt-16 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <nav aria-label="Fil d’Ariane" class="flex flex-wrap items-center gap-2 text-sm text-muted">
                    <a href="{{ url($entity->publicPath()) }}" class="hover:text-ink">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                    <a href="{{ url($entity->slug.'/portfolio') }}" class="hover:text-ink">{{ $p['label'] ?? 'Portfolio' }}</a>
                </nav>
                <h1 class="display rise mt-5 text-balance">{{ $item->title }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3 lg:col-span-4 lg:justify-end">
                <x-ui.share class="share--end" :url="$item->publicUrl()" :title="$item->title.' — '.$entity->name" :text="$item->title.' : une réalisation '.(preg_match('/^[aeiouyhâéèêîôû]/iu', $entity->name) ? 'd’' : 'de ').$entity->name" />
                @if ($item->clientLogoUrl())<img src="{{ $item->clientLogoUrl() }}" alt="{{ $item->client_name ? 'Logo '.$item->client_name : '' }}" class="h-12 w-auto max-w-40 object-contain" loading="lazy">@endif
                @auth('web')
                    <form method="POST" action="{{ route('portfolio.react', $item) }}" id="coeur" data-heart>
                        @csrf
                        <button type="submit" class="heart btn btn-outline" aria-pressed="{{ $hearted ? 'true' : 'false' }}" aria-label="{{ $hearted ? 'Retirer de mes favoris' : 'Ajouter à mes favoris' }}">
                            <x-ui.icon name="heart" class="size-5" /><span class="tabular-nums" data-count>{{ $item->reactions_count }}</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline" id="coeur" aria-label="Se connecter pour ajouter aux favoris"><x-ui.icon name="heart" class="size-5" /><span class="tabular-nums">{{ $item->reactions_count }}</span></a>
                @endauth
            </div>
        </header>

        @if ($item->cover)
            <div class="container-page">
                <div class="work-media rounded-[var(--ilm-radius-lg)]" style="--cover-ratio: 16 / 9; background-image:url('{{ $item->cover->placeholder }}')">
                    <img src="{{ $item->cover->url(1200) }}" srcset="{{ $item->cover->srcset() }}" sizes="(min-width:1280px) 1200px, 100vw"
                         width="{{ $item->cover->width }}" height="{{ $item->cover->height }}" alt="{{ $item->cover->alt }}" fetchpriority="high" decoding="async">
                </div>
            </div>
        @endif

        <section class="section container-page grid gap-12 lg:grid-cols-12" aria-label="Le projet">
            <div class="lg:col-span-7">
                @if ($item->mission)
                    <h2 class="eyebrow">{{ $settings->text('portfolio.mission') }}</h2>
                    <p class="mt-4 text-xl leading-relaxed text-ink-soft whitespace-pre-line">{{ $item->mission }}</p>
                @endif
                @if ($item->testimonial)
                    <figure class="mt-10 border-l-4 border-accent pl-6">
                        <blockquote class="text-2xl leading-snug font-semibold tracking-tight">« {{ $item->testimonial }} »</blockquote>
                        @if ($item->testimonial_author)<figcaption class="mt-3 text-muted">{{ $item->testimonial_author }}</figcaption>@endif
                    </figure>
                @endif
            </div>
            <dl class="grid content-start lg:col-span-4 lg:col-start-9">
                @foreach (array_filter(['Client' => $item->client_name, 'Secteur' => $item->sector, 'Type' => $item->category, 'Date' => $item->realised_on?->translatedFormat('F Y')]) as $label => $value)
                    <div class="flex justify-between gap-4 border-t border-line py-4"><dt class="text-muted">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
                @endforeach
                @if ($item->deliverables)
                    <div class="border-t border-line py-4"><dt class="text-muted">{{ $settings->text('portfolio.deliverables') }}</dt>
                        <dd class="mt-2 flex flex-wrap gap-2">@foreach ($item->deliverables as $deliverable)<span class="badge">{{ $deliverable }}</span>@endforeach</dd></div>
                @endif
            </dl>
        </section>

        @foreach ($item->albums as $album)
            @continue($album->images->isEmpty())
            <section class="container-page pb-16" aria-labelledby="album-{{ $album->id }}">
                <h2 id="album-{{ $album->id }}" class="mb-6 text-2xl font-bold tracking-tight">{{ $album->title }}</h2>
                @if ($album->layout === AlbumLayout::BeforeAfter && $album->images->count() >= 2)
                    @php
                        $before = $album->images[0];
                        $after = $album->images[1];
                    @endphp
                    <div class="before-after mx-auto max-w-5xl" data-before-after>
                        <img src="{{ $before->url(1200) }}" srcset="{{ $before->srcset() }}" sizes="(min-width:1024px) 1024px, 100vw" width="{{ $before->width }}" height="{{ $before->height }}" alt="{{ $before->alt }}" loading="lazy" decoding="async">
                        <img class="after" src="{{ $after->url(1200) }}" srcset="{{ $after->srcset() }}" sizes="(min-width:1024px) 1024px, 100vw" alt="{{ $after->alt }}" loading="lazy" decoding="async">
                        <span class="divider" aria-hidden="true"></span>
                        <span class="tag left-3">{{ $settings->text('portfolio.before') }}</span><span class="tag right-3">{{ $settings->text('portfolio.after') }}</span>
                        <label class="sr-only" for="ba-{{ $album->id }}">{{ $settings->text('portfolio.compare') }}</label>
                        <input id="ba-{{ $album->id }}" type="range" min="0" max="100" value="50">
                    </div>
                @else
                    <div @class(['mosaic', 'mosaic--wide' => $album->layout === AlbumLayout::Mockups])>
                        @foreach ($album->images as $image)
                            <figure>
                                <button type="button" data-open="{{ $index[$image->id] ?? 0 }}" style="background-image:url('{{ $image->placeholder }}')" aria-label="Agrandir : {{ $image->alt }}">
                                    <img src="{{ $image->url(1200) }}" srcset="{{ $image->srcset() }}" sizes="(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw"
                                         width="{{ $image->width }}" height="{{ $image->height }}" alt="{{ $image->alt }}" loading="lazy" decoding="async">
                                </button>
                                @if ($image->caption)<figcaption class="mt-2 text-sm text-muted">{{ $image->caption }}</figcaption>@endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </article>

    @if ($related->isNotEmpty())
        <section class="section border-t border-line container-page" aria-labelledby="related-title" style="--cover-ratio: {{ $ratio }}">
            <h2 id="related-title" class="section-title">{{ $settings->text('portfolio.related') }}</h2>
            <div class="work-grid mt-10">
                @foreach ($related as $other)@include('partials.portfolio-card', ['item' => $other])@endforeach
            </div>
        </section>
    @endif
    @include('sections.contact')

    @if ($lightbox->isNotEmpty())
        <dialog class="lightbox" aria-label="Images en plein écran" data-lightbox
                data-images='@json($lightboxData)'>
            <div class="flex items-center justify-between px-3 py-2">
                <p class="text-sm text-white/70 tabular-nums" data-counter></p>
                <div class="flex items-center gap-2">
                    <button type="button" class="lb-btn" data-share-image data-url="{{ $item->publicUrl() }}" data-title="{{ $item->title }} — {{ $entity->name }}" aria-label="Partager cette image"><x-ui.icon name="share" class="size-6" /></button>
                    <button type="button" class="lb-btn" data-close aria-label="Fermer"><x-ui.icon name="close" class="size-6" /></button>
                </div>
            </div>
            <figure><img alt="" data-image></figure>
            <div class="flex items-center justify-between gap-3 px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <button type="button" class="lb-btn" data-prev aria-label="Image précédente"><x-ui.icon name="arrow-left" class="size-6" /></button>
                <p class="text-center text-sm text-white/80" data-caption></p>
                <button type="button" class="lb-btn" data-next aria-label="Image suivante"><x-ui.icon name="arrow" class="size-6" /></button>
            </div>
        </dialog>
    @endif

    <script>
        (() => {
            // View counter: one beacon once the page is shown (the server ignores reloads and robots).
            const send = () => navigator.sendBeacon ? navigator.sendBeacon(@json(route('portfolio.view', $item))) : fetch(@json(route('portfolio.view', $item)), { method: 'POST', keepalive: true });
            if (document.visibilityState === 'visible') setTimeout(send, 1500); else document.addEventListener('visibilitychange', () => setTimeout(send, 1500), { once: true });

            // Heart without reloading the page.
            const heart = document.querySelector('[data-heart]');
            heart?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const button = heart.querySelector('button');
                const res = await fetch(heart.action, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': heart.querySelector('[name=_token]').value } });
                if (!res.ok) { heart.submit(); return; }
                const data = await res.json();
                button.setAttribute('aria-pressed', String(data.hearted));
                button.setAttribute('aria-label', data.hearted ? 'Retirer de mes favoris' : 'Ajouter à mes favoris');
                button.querySelector('[data-count]').textContent = data.count;
            });

            // Before and after.
            document.querySelectorAll('[data-before-after]').forEach((box) => {
                const input = box.querySelector('input');
                input.addEventListener('input', () => box.style.setProperty('--split', input.value + '%'));
            });

            // Full screen with swipe on mobile, arrows on the keyboard.
            const box = document.querySelector('[data-lightbox]');
            if (!box) return;
            const images = JSON.parse(box.dataset.images);
            const img = box.querySelector('[data-image]');
            let current = 0;
            const show = (i) => {
                current = (i + images.length) % images.length;
                const item = images[current];
                img.src = item.src; img.srcset = item.srcset; img.sizes = '100vw'; img.alt = item.alt || '';
                box.querySelector('[data-caption]').textContent = item.caption || '';
                box.querySelector('[data-counter]').textContent = (current + 1) + ' / ' + images.length;
            };
            document.querySelectorAll('[data-open]').forEach((b) => b.addEventListener('click', () => { show(Number(b.dataset.open)); box.showModal(); }));
            box.querySelector('[data-close]').addEventListener('click', () => box.close());
            // Share the picture itself where the phone allows it, with the link of the work; else the link.
            const shareButton = box.querySelector('[data-share-image]');
            shareButton.addEventListener('click', async () => {
                const link = { title: shareButton.dataset.title, text: shareButton.dataset.title, url: shareButton.dataset.url };
                try {
                    const blob = await (await fetch(images[current].src)).blob();
                    const file = new File([blob], 'ilmaan-' + (current + 1) + '.' + (blob.type.split('/')[1] || 'webp'), { type: blob.type });
                    if (navigator.canShare && navigator.canShare({ files: [file] })) { await navigator.share({ ...link, files: [file] }); return; }
                } catch (e) { if (e.name === 'AbortError') return; }
                if (navigator.share) { navigator.share(link).catch(() => {}); return; }
                window.open('https://wa.me/?text=' + encodeURIComponent(link.title + ' ' + link.url), '_blank', 'noopener');
            });
            box.querySelector('[data-prev]').addEventListener('click', () => show(current - 1));
            box.querySelector('[data-next]').addEventListener('click', () => show(current + 1));
            box.addEventListener('keydown', (e) => { if (e.key === 'ArrowLeft') show(current - 1); if (e.key === 'ArrowRight') show(current + 1); });
            let startX = null;
            box.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
            box.addEventListener('touchend', (e) => {
                if (startX === null) return;
                const dx = e.changedTouches[0].clientX - startX;
                if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
                startX = null;
            });
            box.querySelector('figure').addEventListener('click', (e) => { if (e.target === e.currentTarget) box.close(); });
        })();
    </script>
    @include('partials.portfolio-seen')
</x-layouts.public>
