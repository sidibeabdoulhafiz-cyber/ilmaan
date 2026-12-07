@php
    $title = $settings->text('guide.title');
@endphp
<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal"
    :title="$title.' — '.$entity->name" :description="$settings->text('guide.description')" :canonical="route('guide.show')"
    :breadcrumbs="[[$entity->name, url($entity->publicPath())], [$title, route('guide.show')]]">
    <div class="container-page grid gap-12 pt-10 pb-20 md:pt-16 lg:grid-cols-12">
        <article class="lg:col-span-8">
            <nav aria-label="Fil d’Ariane" class="flex flex-wrap items-center gap-2 text-sm text-muted">
                <a href="{{ url($entity->publicPath()) }}" class="tap hover:text-ink">{{ $entity->name }}</a><span aria-hidden="true">/</span>
                <span aria-current="page">{{ $title }}</span>
            </nav>
            <h1 class="mt-5 text-4xl font-bold tracking-tight text-balance sm:text-5xl">{{ $title }}</h1>
            <p class="mt-4 text-sm text-muted">{{ $settings->text('legal.updated') }} <time datetime="{{ $updatedAt->format('Y-m-d') }}">{{ \Illuminate\Support\Carbon::instance($updatedAt)->locale('fr')->isoFormat('D MMMM YYYY') }}</time></p>
            <p class="mt-6"><a href="{{ route('guide.pdf') }}" class="btn btn-outline w-full sm:w-auto"><x-ui.icon name="download" />{{ $settings->text('guide.download') }}</a></p>
            <details class="card mt-8 lg:hidden">
                <summary class="tap cursor-pointer font-semibold">{{ $settings->text('guide.contents') }}</summary>
                <ol class="mt-2 grid">
                    @foreach ($toc as $entry)<li><a href="#{{ $entry['id'] }}" class="tap text-ink-soft">{{ $entry['title'] }}</a></li>@endforeach
                </ol>
            </details>
            <div class="legal-prose mt-10 [&_h2]:scroll-mt-24">{!! $html !!}</div>
        </article>
        <aside class="hidden lg:col-span-4 lg:block">
            <nav class="lg:sticky lg:top-24" aria-labelledby="guide-toc">
                <h2 id="guide-toc" class="text-sm font-semibold tracking-[0.14em] text-muted uppercase">{{ $settings->text('guide.contents') }}</h2>
                <ol class="mt-3 grid">
                    @foreach ($toc as $entry)
                        <li><a href="#{{ $entry['id'] }}" class="tap text-ink-soft hover:text-ink">{{ $entry['title'] }}</a></li>
                    @endforeach
                </ol>
            </nav>
        </aside>
    </div>
</x-layouts.public>
