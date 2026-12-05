<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal">
    @include('partials.hero')

    {{-- Work already delivered, shown while the entity opens. --}}
    @if ($portfolioItems->isNotEmpty())
        @include('sections.portfolio')
    @endif

    <section class="section container-page grid gap-8 lg:grid-cols-12" aria-labelledby="waitlist-title">
        <div class="lg:col-span-5">
            <h2 id="waitlist-title" class="section-title text-balance">{{ $settings->get('waitlist.title', 'Liste d’attente') }}</h2>
            @if ($text = $settings->get('waitlist.text'))
                <p class="mt-4 text-lg text-muted">{{ $text }}</p>
            @endif
        </div>
        <div class="lg:col-span-6 lg:col-start-7">

            @if (session('waitlist_ok'))
                <p class="alert alert-success" role="status"><x-ui.icon name="check" class="size-5 shrink-0" />{{ $settings->get('waitlist.success', 'Merci, votre inscription est enregistrée.') }}</p>
            @else
                <form method="POST" action="{{ route('waitlist.store', $entity->slug) }}" class="card grid gap-3 sm:p-8" novalidate data-busy>
                    @csrf
                    <div class="hp" aria-hidden="true">
                        <label for="website">Site web</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <label for="waitlist-email" class="label">{{ __('auth_ui.email') }}</label>
                    <input id="waitlist-email" name="email" type="email" inputmode="email" autocomplete="email" spellcheck="false" required
                           value="{{ old('email') }}" class="field" placeholder="vous@exemple.ci…"
                           @error('email') aria-invalid="true" aria-describedby="waitlist-email-error" @enderror>
                    @error('email')
                        <p id="waitlist-email-error" class="field-error"><x-ui.icon name="alert" class="size-4 shrink-0" />{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn btn-primary btn-lg mt-2"><span class="spinner busy-spinner"></span>{{ $settings->get('waitlist.cta', 'M’inscrire') }}</button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.public>
