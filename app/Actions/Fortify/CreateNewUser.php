<?php

namespace App\Actions\Fortify;

use App\Actions\Emailing\RecordConsent;
use App\Actions\Referrals\AttachReferral;
use App\Enums\LegalPageKey;
use App\Models\LegalPage;
use App\Models\ReferralCode;
use App\Models\Role;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordRules;

    /** @param  array<string, mixed>  $input */
    public function create(array $input): User
    {
        $input['phone'] = Phone::normalize($input['phone'] ?? null);
        $input['email'] = mb_strtolower(trim((string) ($input['email'] ?? '')));
        // CDC 11.2: the code typed in; the one kept from a referral link when the form had no such field.
        $typed = array_key_exists('referral_code', $input) ? $input['referral_code']
            : (request()->hasSession() ? request()->session()->get(ReferralCode::SESSION_KEY) : null);
        $input['referral_code'] = ReferralCode::normalize(is_string($typed) ? $typed : null) ?: null;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN, Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
            'referral_code' => ['nullable', 'string', 'max:20', Rule::exists('referral_codes', 'code')->where('is_active', true)],
        ], ['referral_code.exists' => __('referrals.register_code_invalid')])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'],
            'terms_accepted_at' => now(), // CDC 6.1: timestamped acceptance
            // ...and the version numbers accepted (null while a text is not yet published).
            'legal_acceptances' => LegalPage::versionsInForce([LegalPageKey::TermsOfUse, LegalPageKey::Privacy]),
        ]);

        if (Role::query()->where('name', Role::CLIENT)->exists()) {
            $user->assignRole(Role::CLIENT);
        }

        // CDC 13: consent to marketing emails is opt-in, logged with its source.
        app(RecordConsent::class)($user, ! empty($input['marketing']), 'sign-up', request()->ip());

        app(AttachReferral::class)($user, $input['referral_code'], request()->ip(), request()->cookie(ReferralCode::DEVICE_COOKIE));
        if (request()->hasSession()) {
            request()->session()->forget(ReferralCode::SESSION_KEY);
        }

        return $user;
    }
}
