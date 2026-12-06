<x-layouts.client :title="__('client.preferences_title')" active="/espace/preferences">
    <h1 class="rise text-3xl font-bold tracking-tight">{{ __('client.preferences_title') }}</h1>
    <form method="POST" action="{{ route('client.preferences.update') }}" class="card rise rise-1 grid gap-5" data-busy>
        @csrf
        @method('PUT')
        <label class="flex min-h-12 items-start gap-3">
            <input type="checkbox" name="email_consent" value="1" class="mt-1 size-5 shrink-0" @checked(old('email_consent', $user->email_consent))>
            <span><span class="block font-medium">{{ __('client.email_consent') }}</span><span class="text-sm text-muted">{{ __('client.email_consent_hint') }}</span></span>
        </label>
        <fieldset class="grid gap-2">
            <legend class="label mb-2">{{ __('client.topics') }}</legend>
            @foreach ($topics as $value => $label)
                <label class="flex min-h-12 items-center gap-3">
                    <input type="checkbox" name="topics[]" value="{{ $value }}" class="size-5 shrink-0" @checked(in_array($value, old('topics', $user->topics ?? []), true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
        <button class="btn btn-primary w-full sm:w-auto sm:justify-self-start"><span class="spinner busy-spinner"></span>{{ __('client.preferences_save') }}</button>
    </form>
</x-layouts.client>
