<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="'Démarrer mon brief — '.$entity->name"
    :canonical="url($entity->slug.'/brief')">
    <section class="container-page grid gap-10 py-12 md:py-16 lg:grid-cols-12 lg:gap-12" aria-labelledby="brief-title">
        <header class="lg:col-span-5">
            <div class="lg:sticky lg:top-28">
                <p class="eyebrow rise">Brief</p>
                <h1 id="brief-title" class="section-title rise rise-1 mt-3 text-balance">Parlez-nous de votre projet</h1>
                <p class="rise rise-2 mt-4 text-lg text-muted">Une question à la fois, environ 10 minutes. Vos réponses sont enregistrées au fur et à mesure : vous pouvez reprendre plus tard.</p>
                @if ($pack)
                    <p class="rise rise-2 mt-6 inline-flex items-center gap-2 rounded-[var(--ilm-radius)] bg-surface-alt px-3 py-2 text-sm font-semibold"><x-ui.icon name="check" class="size-4 text-accent-text" />Pack choisi : {{ $pack->name }}</p>
                @endif
                @guest<p class="rise rise-3 mt-6 text-sm text-muted">Vous serez invité à vous connecter ou à créer votre compte avant de commencer.</p>@endguest
            </div>
        </header>
        <div class="lg:col-span-7">
            <h2 class="label text-muted">Choisissez votre besoin</h2>
            <ol class="mt-2 border-b border-line">
                @foreach ($templates as $i => $template)
                    <li class="index-row group sm:grid-cols-[3rem_1fr_auto] sm:px-3">
                        <span class="index text-sm">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="text-xl font-bold tracking-tight sm:text-2xl">
                                <a href="{{ route('client.briefs.start', array_filter(['template' => $template->id, 'pack' => $pack?->id])) }}" class="stretched">{{ $template->name }}</a>
                            </h3>
                            @if ($template->description)<p class="mt-1 text-muted">{{ $template->description }}</p>@endif
                        </div>
                        <x-ui.icon name="arrow" class="hidden size-5 text-muted transition-transform duration-200 group-hover:translate-x-1 group-hover:text-ink sm:block" />
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
</x-layouts.public>
