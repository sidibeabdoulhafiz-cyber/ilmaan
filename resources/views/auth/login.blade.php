<x-layouts.auth :title="__('auth_ui.login_title')">
    @if (str_contains((string) session('url.intended'), '/brief'))
        <p class="alert alert-info mb-6" role="status">{{ __('auth_ui.login_for_brief') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="grid gap-4" data-busy>
        @csrf
        <x-field name="login" :label="__('auth_ui.login_identifier')" autocomplete="username" required />
        <x-field name="password" type="password" :label="__('auth_ui.password')" autocomplete="current-password" required />
        <label class="tap gap-3"><input type="checkbox" name="remember" class="size-5 accent-accent"> {{ __('auth_ui.remember') }}</label>
        <button type="submit" class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('auth_ui.login_submit') }}</button>
    </form>
    <p class="mt-4 grid gap-1">
        <a href="{{ route('password.request') }}" class="tap link text-sm">{{ __('auth_ui.forgot') }}</a>
        <a href="{{ route('register') }}" class="tap link text-sm">{{ __('auth_ui.no_account') }}</a>
    </p>
</x-layouts.auth>
