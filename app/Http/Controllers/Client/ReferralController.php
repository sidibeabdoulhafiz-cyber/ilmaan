<?php

namespace App\Http\Controllers\Client;

use App\Enums\ReferralStatus;
use App\Enums\RewardGrantStatus;
use App\Http\Controllers\Controller;
use App\Models\CreditLedgerEntry;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardGrant;
use App\Models\User;
use App\Support\LoyaltySettings;
use App\Support\ReferralSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

/** CDC 11.2: the client's code and link, their results, rewards and credit history. */
class ReferralController extends Controller
{
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $open = ReferralSettings::enabled();
        $code = $open ? ReferralCode::forUser($user) : ReferralCode::query()->where('user_id', $user->id)->first();
        $referrals = Referral::query()->where('referrer_id', $user->id);

        if ($code !== null) {
            // Marks this browser as the referrer's (one year), for the self-referral check at sign-up.
            Cookie::queue(ReferralCode::DEVICE_COOKIE, $code->code, 60 * 24 * 365);
        }

        return response()->view('client.referrals.index', [
            'open' => $open,
            'code' => $code,
            'safetyDays' => ReferralSettings::safetyDays(),
            'signups' => (clone $referrals)->where('status', '!=', ReferralStatus::Rejected->value)->count(),
            'paid' => (clone $referrals)->whereIn('status', [ReferralStatus::Qualified->value, ReferralStatus::Rewarded->value])->count(),
            'earned' => (int) RewardGrant::query()->where('user_id', $user->id)->whereNotNull('referral_id')
                ->whereIn('status', [RewardGrantStatus::Acquired->value, RewardGrantStatus::Used->value, RewardGrantStatus::Expired->value])->sum('amount'),
            'balance' => CreditLedgerEntry::balanceOf($user),
            'grants' => RewardGrant::query()->where('user_id', $user->id)->whereNotNull('referral_id')->where('status', '!=', RewardGrantStatus::Cancelled->value)
                ->with('referral.referee')->latest('id')->limit(50)->get(),
            'birthDate' => $user->birth_date,
            'birthdayOffer' => LoyaltySettings::birthdayPercent() !== null,
            'ledger' => CreditLedgerEntry::query()->where('user_id', $user->id)->latest('id')->limit(50)->get(),
        ]);
    }

    /** CDC 11.4: the optional birth date, for the birthday offer. */
    public function birthday(Request $request): RedirectResponse
    {
        $data = $request->validate(['birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01']]);
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['birth_date' => $data['birth_date'] ?? null])->save();

        return redirect()->route('client.referrals')->with('status', __('referrals.birthday_saved'));
    }
}
