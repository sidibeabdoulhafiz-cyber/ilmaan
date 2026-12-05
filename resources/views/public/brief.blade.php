<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="'Démarrer mon brief — '.$entity->name"
    :description="'Décrivez votre projet en quelques minutes, depuis votre téléphone : '.$entity->name.' vous répond avec un devis.'"
    :canonical="url($entity->slug.'/brief')">
    <section class="container-page grid gap-10 py-12 md:py-16 lg:grid-cols-12 lg:gap-12" aria-labelledby="brief-title">
        <header class="lg:col-span-5">
            <div class="lg:sticky lg:top-28">
                <p class="eyebrow rise">{{ $settings->text('brief.eyebrow') }}</p>
                <h1 id="brief-title" class="section-title rise rise-1 mt-3 text-balance">{{ $settings->text('brief.title') }}</h1>
                <p class="rise rise-2 mt-4 text-lg text-muted">{{ $settings->text('brief.lead') }}</p>
                @if ($pack)
                    <p class="rise rise-2 mt-6 inline-flex items-center gap-2 rounded-[var(--ilm-radius)] bg-surface-alt px-3 py-2 text-sm font-semibold"><x-ui.icon name="check" class="size-4 text-accent-text" />{{ $settings->text('brief.chosen_pack') }} {{ $pack->name }}</p>
                @endif
                @guest<p class="rise rise-3 mt-6 text-sm text-muted">{{ $settings->text('brief.sign_in_note') }}</p>@endguest
            </div>
        </header>
        <div class="lg:col-span-7">
            <h2 class="label text-muted">{{ $settings->text('brief.choose') }}</h2>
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
