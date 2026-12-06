<x-layouts.auth :title="__('auth_ui.register_title')">
    <form method="POST" action="{{ route('register') }}" class="grid gap-4" data-busy>
        @csrf
        <x-field name="name" :label="__('auth_ui.name')" autocomplete="name" required />
        <x-field name="email" type="email" :label="__('auth_ui.email')" autocomplete="email" inputmode="email" required />
        <x-field name="phone" type="tel" :label="__('auth_ui.phone')" autocomplete="tel" inputmode="tel" :hint="__('auth_ui.phone_hint')" placeholder="+225 07 00 00 00 00…" />
        <x-field name="password" type="password" :label="__('auth_ui.password')" autocomplete="new-password" :hint="__('auth_ui.password_hint')" required />
        <x-field name="password_confirmation" type="password" :label="__('auth_ui.password_confirm')" autocomplete="new-password" required />
        <x-field name="referral_code" :label="__('referrals.register_code')" :hint="__('referrals.register_code_hint')" :value="session(\App\Models\ReferralCode::SESSION_KEY)" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="20" />
        <div class="grid gap-1">
            <label class="flex min-h-12 items-start gap-3">
                <input type="checkbox" name="terms" value="1" class="mt-1 size-5 shrink-0" @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                <span>{{ __('auth_ui.terms_before') }} <a href="{{ \App\Models\LegalPage::urlFor(\App\Enums\LegalPageKey::TermsOfUse) }}" class="link" target="_blank" rel="noopener">{{ __('auth_ui.terms_link') }}</a> {{ __('auth_ui.terms_and') }} <a href="{{ \App\Models\LegalPage::urlFor(\App\Enums\LegalPageKey::Privacy) }}" class="link" target="_blank" rel="noopener">{{ __('auth_ui.privacy_link') }}</a>.</span>
            </label>
            @error('terms')<p id="terms-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex min-h-12 items-start gap-3">
            <input type="checkbox" name="marketing" value="1" class="mt-1 size-5 shrink-0" @checked(old('marketing'))>
            <span>{{ __('auth_ui.marketing') }}</span>
        </label>
        <button type="submit" class="btn btn-primary btn-lg"><span class="spinner busy-spinner"></span>{{ __('auth_ui.register_submit') }}</button>
    </form>
    <p class="mt-4"><a href="{{ route('login') }}" class="tap link text-sm">{{ __('auth_ui.has_account') }}</a></p>
</x-layouts.auth>
