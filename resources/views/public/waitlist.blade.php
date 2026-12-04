<x-layouts.public :entity="$entity" :settings="$settings" :entities="$entities" :portal="$portal">
    @include('partials.hero')

    <section class="container-page py-12" aria-labelledby="waitlist-title">
        <div class="max-w-xl">
            <h2 id="waitlist-title" class="section-title">{{ $settings->get('waitlist.title', 'Liste d’attente') }}</h2>
            @if ($text = $settings->get('waitlist.text'))
                <p class="mt-2 text-muted">{{ $text }}</p>
            @endif

            @if (session('waitlist_ok'))
                <p class="notice mt-6" role="status">{{ $settings->get('waitlist.success', 'Merci, votre inscription est enregistrée.') }}</p>
            @else
                <form method="POST" action="{{ route('waitlist.store', $entity->slug) }}" class="mt-6 grid gap-3" novalidate>
                    @csrf
                    <div class="hp" aria-hidden="true">
                        <label for="website">Site web</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <label for="waitlist-email" class="font-semibold">{{ __('auth_ui.email') }}</label>
                    <input id="waitlist-email" name="email" type="email" inputmode="email" autocomplete="email" spellcheck="false" required
                           value="{{ old('email') }}" class="field" placeholder="vous@exemple.ci…"
                           @error('email') aria-invalid="true" aria-describedby="waitlist-email-error" @enderror>
                    @error('email')
                        <p id="waitlist-email-error" class="field-error">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn btn-primary btn-lg">{{ $settings->get('waitlist.cta', 'M’inscrire') }}</button>
                </form>
            @endif
        </div>
    </section>
</x-layouts.public>
