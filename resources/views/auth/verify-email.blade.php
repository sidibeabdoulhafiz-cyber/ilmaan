<x-layouts.auth :title="__('auth_ui.verify_title')">
    <p class="text-ink-soft">{{ __('auth_ui.verify_intro', ['email' => $email]) }}</p>
    <form method="POST" action="{{ route('verification.check') }}" class="mt-6 grid gap-4" data-busy>
        @csrf
        <x-field name="code" :label="__('auth_ui.code_label')" autocomplete="one-time-code" inputmode="numeric" maxlength="7" pattern="[0-9 ]*" class="text-center text-2xl font-semibold tracking-[0.4em] tabular-nums" required autofocus />
        <button type="submit" class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('auth_ui.code_submit') }}</button>
    </form>
    <form method="POST" action="{{ route('verification.resend') }}" class="mt-4">
        @csrf
        <button type="submit" class="tap link text-sm">{{ __('auth_ui.code_resend') }}</button>
    </form>
</x-layouts.auth>
