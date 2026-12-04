<x-layouts.auth :title="__('auth_ui.login_title')">
    <form method="POST" action="{{ route('login') }}" class="grid gap-4">
        @csrf
        <x-field name="login" :label="__('auth_ui.login_identifier')" autocomplete="username" required />
        <x-field name="password" type="password" :label="__('auth_ui.password')" autocomplete="current-password" required />
        <label class="tap gap-3"><input type="checkbox" name="remember" class="size-5"> {{ __('auth_ui.remember') }}</label>
        <button type="submit" class="btn btn-primary btn-lg">{{ __('auth_ui.login_submit') }}</button>
    </form>
    <p class="mt-4 grid gap-1">
        <a href="{{ route('password.request') }}" class="tap footer-link">{{ __('auth_ui.forgot') }}</a>
        <a href="{{ route('register') }}" class="tap footer-link">{{ __('auth_ui.no_account') }}</a>
    </p>
</x-layouts.auth>
