<x-layouts.client :title="__('client.profile_title')" active="/espace/profil">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('client.profile_title') }}</h1>

    <form method="POST" action="{{ route('client.profile.update') }}" class="card rise rise-1 grid gap-5" data-busy>
        @csrf
        @method('PUT')
        <h2 class="text-lg font-bold">{{ __('client.profile_details') }}</h2>
        <div class="grid gap-2">
            <label for="name" class="label">{{ __('client.profile_name') }}</label>
            <input id="name" name="name" class="field" required maxlength="120" autocomplete="name" value="{{ old('name', $user->name) }}">
        </div>
        <div class="grid gap-2">
            <label for="phone" class="label">{{ __('client.profile_phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="tel" class="field" autocomplete="tel" placeholder="+225 07 00 00 00 00" value="{{ old('phone', $user->phone) }}">
        </div>
        <div class="grid gap-2">
            <p class="label">{{ __('client.profile_email') }}</p>
            <p class="font-medium break-all">{{ $user->email }}</p>
            <p class="text-sm text-muted">{{ __('client.profile_email_hint') }}</p>
        </div>
        <button class="btn btn-primary w-full sm:w-auto sm:justify-self-start">{{ __('client.profile_save') }}</button>
    </form>

    <form method="POST" action="{{ route('client.profile.password') }}" class="card rise rise-2 grid gap-5" data-busy>
        @csrf
        @method('PUT')
        <h2 class="text-lg font-bold">{{ __('client.password_title') }}</h2>
        <div class="grid gap-2">
            <label for="current_password" class="label">{{ __('client.password_current') }}</label>
            <input id="current_password" name="current_password" type="password" class="field" required autocomplete="current-password">
        </div>
        <div class="grid gap-2">
            <label for="password" class="label">{{ __('client.password_new') }}</label>
            <input id="password" name="password" type="password" class="field" required minlength="10" autocomplete="new-password" aria-describedby="password-hint">
            <p id="password-hint" class="text-sm text-muted">{{ __('client.password_new_hint') }}</p>
        </div>
        <div class="grid gap-2">
            <label for="password_confirmation" class="label">{{ __('client.password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="field" required autocomplete="new-password">
        </div>
        <button class="btn btn-outline w-full sm:w-auto sm:justify-self-start">{{ __('client.password_submit') }}</button>
    </form>

    <section class="card rise rise-3 grid gap-4" aria-labelledby="data-title">
        <h2 id="data-title" class="text-lg font-bold">{{ __('client.data_title') }}</h2>
        <p class="text-ink-soft">{{ __('client.data_text') }}</p>
        <a href="{{ route('client.profile.export') }}" class="btn btn-outline w-full sm:w-auto sm:justify-self-start"><x-ui.icon name="download" />{{ __('client.data_download') }}</a>
        <a href="{{ route('client.preferences') }}" class="tap text-sm font-medium underline underline-offset-4">{{ __('client.preferences_link') }}</a>
        <a href="{{ route('guide.show') }}" class="tap text-sm font-medium underline underline-offset-4">{{ __('client.guide_link') }}</a>
    </section>

    <section class="card grid gap-4" aria-labelledby="deletion-title">
        <h2 id="deletion-title" class="text-lg font-bold">{{ __('client.deletion_title') }}</h2>
        @if ($user->deletion_requested_at)
            <p class="status status-neutral justify-self-start">{{ __('client.deletion_pending', ['date' => $user->deletion_requested_at->format('d/m/Y')]) }}</p>
        @else
            <p class="text-ink-soft">{{ __('client.deletion_text') }}</p>
            <form method="POST" action="{{ route('client.profile.deletion') }}" class="grid gap-4" data-busy>
                @csrf
                <div class="grid gap-2">
                    <label for="deletion_password" class="label">{{ __('client.password_current') }}</label>
                    <input id="deletion_password" name="current_password" type="password" class="field" required autocomplete="current-password">
                </div>
                <button class="btn btn-ghost w-full text-danger sm:w-auto sm:justify-self-start">{{ __('client.deletion_submit') }}</button>
            </form>
        @endif
    </section>
</x-layouts.client>
