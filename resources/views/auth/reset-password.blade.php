<x-layouts.auth :title="__('auth_ui.reset_title')">
    <form method="POST" action="{{ route('password.update') }}" class="grid gap-4" data-busy>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" type="email" :label="__('auth_ui.email')" autocomplete="email" inputmode="email" :value="$request->email" required />
        <x-field name="password" type="password" :label="__('auth_ui.password')" autocomplete="new-password" :hint="__('auth_ui.password_hint')" required />
        <x-field name="password_confirmation" type="password" :label="__('auth_ui.password_confirm')" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('auth_ui.reset_submit') }}</button>
    </form>
</x-layouts.auth>
