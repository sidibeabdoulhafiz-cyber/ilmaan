<x-layouts.auth :title="__('auth_ui.forgot_title')">
    <form method="POST" action="{{ route('password.email') }}" class="grid gap-4" data-busy>
        @csrf
        <x-field name="email" type="email" :label="__('auth_ui.email')" autocomplete="email" inputmode="email" required />
        <button type="submit" class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('auth_ui.forgot_submit') }}</button>
    </form>
</x-layouts.auth>
