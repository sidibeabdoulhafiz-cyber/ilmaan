<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal" :title="'Démarrer mon brief — '.$entity->name">
    <section class="container-page grid max-w-3xl gap-6 py-10">
        <header>
            <p class="section-label">Brief</p>
            <h1 class="mt-2 text-3xl font-bold">Parlez-nous de votre projet</h1>
            <p class="mt-3 text-lg text-muted">Une question à la fois, environ 10 minutes. Vos réponses sont enregistrées au fur et à mesure : vous pouvez reprendre plus tard.</p>
            @if ($pack)<p class="mt-3 font-semibold">Pack choisi : {{ $pack->name }}</p>@endif
        </header>
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($templates as $template)
                <li>
                    <a href="{{ route('client.briefs.start', array_filter(['template' => $template->id, 'pack' => $pack?->id])) }}" class="card tap grid h-full gap-1 hover:border-primary">
                        <span class="text-lg font-semibold">{{ $template->name }}</span>
                        @if ($template->description)<span class="text-muted">{{ $template->description }}</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>
        @guest<p class="text-sm text-muted">Vous serez invité à vous connecter ou à créer votre compte avant de commencer.</p>@endguest
    </section>
</x-layouts.public>
