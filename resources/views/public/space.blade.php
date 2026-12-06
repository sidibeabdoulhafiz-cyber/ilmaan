@php
    use App\Support\Money;
    $description = $space->summary ?: $space->kind->label().' — '.$entity->name.'.';
    $image = $space->coverUrl(1200);
    $data = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Place',
        'name' => $space->name,
        'description' => $description,
        'image' => $image ?? $space->images->first()?->url(1200),
        'photo' => $space->images->map(fn ($p) => ['@type' => 'ImageObject', 'contentUrl' => $p->url(1200), 'description' => $p->alt])->values()->all() ?: null,
        'maximumAttendeeCapacity' => $space->capacity,
        'containedInPlace' => ['@type' => 'Place', 'name' => $entity->name, 'url' => url($entity->publicPath())],
    ]);
    $steps = array_values(array_filter(array_map('trim', explode("\n", $settings->text('spaces.steps')))));
    $bookUrl = route('client.bookings.create', $space);
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$space->name.' — '.$entity->name" :description="$description" :canonical="$space->publicUrl()" :image="$image"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$settings->text('spaces.title'), url($entity->slug.'#espaces')], [$space->name, $space->publicUrl()]]">
    <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <section @class(['hero', 'hero--photo' => $space->coverUrl(), 'hero--aurora' => ! $space->coverUrl()]) aria-labelledby="space-title">
        @if ($space->coverUrl())
            <div class="hero-photo" @if ($space->cover_placeholder) style="background-image:url('{{ $space->cover_placeholder }}')" @endif>
                <img src="{{ $space->coverUrl(1200) }}" srcset="{{ $space->coverSrcset() }}" sizes="100vw"
                     width="{{ $space->cover_width }}" height="{{ $space->cover_height }}" alt="{{ $space->cover_alt }}" fetchpriority="high" decoding="async">
            </div>
        @endif
        <div class="container-page grid w-full gap-10 pt-14 pb-16 md:pt-20 md:pb-24 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <nav aria-label="Fil d’Ariane" class="rise flex flex-wrap items-center gap-2 text-sm text-white/60">
                    <a href="{{ url($entity->publicPath()) }}" class="tap hover:text-white">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                    <a href="{{ url($entity->slug.'#espaces') }}" class="tap hover:text-white">{{ $settings->text('spaces.title') }}</a>
                </nav>
                <p class="rise rise-1 mt-6 text-sm font-medium tracking-wide text-white/70 uppercase">{{ $space->kind->label() }}</p>
                <h1 id="space-title" class="hero-title rise rise-1 mt-2">{{ $space->name }}</h1>
                @if ($space->summary)<p class="rise rise-2 mt-5 max-w-2xl text-xl text-white/75">{{ $space->summary }}</p>@endif
            </div>
            <div class="rise rise-3 lg:col-span-4">
                <p class="text-3xl font-bold tabular-nums">{{ $space->price ? Money::fcfa($space->price) : $settings->text('spaces.on_request') }}</p>
                @if ($space->price)<p class="text-sm text-white/60">{{ $space->price_unit->per() }}</p>@endif
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ $bookUrl }}" class="btn btn-inverse btn-lg w-full sm:w-auto">{{ $settings->text('spaces.book') }}<x-ui.icon name="arrow" class="nudge" /></a>
                    <x-ui.share :url="$space->publicUrl()" :title="$space->name.' — '.$entity->name" :text="$description" tone="dark" />
                </div>
            </div>
        </div>
    </section>

    @if ($space->images->isNotEmpty())
        <section class="section container-page" aria-labelledby="photos-title">
            <h2 id="photos-title" class="sr-only">{{ $settings->text('spaces.photos') }}</h2>
            <div class="mosaic">
                @foreach ($space->images as $i => $photo)
                    <figure>
                        <button type="button" data-open="{{ $i }}" style="background-image:url('{{ $photo->placeholder }}')" aria-label="Agrandir : {{ $photo->alt }}">
                            <img src="{{ $photo->url(1200) }}" srcset="{{ $photo->srcset() }}" sizes="(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw"
                                 width="{{ $photo->width }}" height="{{ $photo->height }}" alt="{{ $photo->alt }}" @if ($i > 2) loading="lazy" @endif decoding="async">
                        </button>
                        @if ($photo->caption)<figcaption class="mt-2 text-sm text-muted">{{ $photo->caption }}</figcaption>@endif
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="section container-page grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @if ($space->description)<p class="text-xl leading-relaxed whitespace-pre-line text-ink-soft">{{ $space->description }}</p>@endif
            @if ($steps)
                <h2 class="mt-10 text-2xl font-bold tracking-tight">{{ $settings->text('spaces.how') }}</h2>
                <ol class="mt-6 grid gap-3">
                    @foreach ($steps as $i => $step)<li class="flex gap-3 border-t border-line pt-3"><span class="index text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>{{ $step }}</li>@endforeach
                </ol>
            @endif
        </div>
        <dl class="grid content-start gap-0 lg:col-span-4 lg:col-start-9">
            @if ($space->capacity)<div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $settings->text('spaces.capacity') }}</dt><dd class="text-right font-semibold">{{ $space->capacity }} {{ $settings->text('spaces.people') }}</dd></div>@endif
            <div class="flex justify-between gap-2 border-t border-line py-4"><dt class="text-muted">{{ $settings->text('spaces.deposit') }}</dt><dd class="text-right font-semibold">{{ $space->deposit_percent }} %</dd></div>
        </dl>
    </section>

    <section id="disponibilites" class="section container-page scroll-mt-20" aria-labelledby="calendar-title">
        @include('sections.heading', ['id' => 'calendar-title', 'label' => $space->name, 'title' => $settings->text('spaces.calendar'), 'lead' => $settings->text('spaces.calendar_lead')])
        <div class="mt-8 max-w-2xl">
            @include('partials.taken-periods', ['taken' => $taken, 'empty' => $settings->text('spaces.calendar_empty')])
            <a href="{{ $bookUrl }}" class="btn btn-primary mt-8 w-full sm:w-auto">{{ $settings->text('spaces.book') }}<x-ui.icon name="arrow" class="nudge" /></a>
        </div>
    </section>
    @include('sections.contact')
    @include('partials.lightbox', [
        'images' => $space->images->map(fn ($p) => ['src' => $p->url(2000), 'srcset' => $p->srcset(), 'alt' => $p->alt, 'caption' => $p->caption])->values()->all(),
        'shareUrl' => $space->publicUrl(), 'shareTitle' => $space->name.' — '.$entity->name,
    ])
</x-layouts.public>
