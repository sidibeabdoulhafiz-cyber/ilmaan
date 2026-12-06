<?php

namespace App\Http\Controllers\Client;

use App\Actions\Partners\RequestPartnership;
use App\Enums\PartnerKind;
use App\Enums\ReferralStatus;
use App\Enums\RewardGrantStatus;
use App\Http\Controllers\Controller;
use App\Models\PartnerMaterial;
use App\Models\PartnerProfile;
use App\Models\PartnerTier;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardGrant;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PartnerRequested;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CDC 3 and 11.3: the "Partenaire" tab of the client space — request, then a mobile dashboard. */
class PartnerController extends Controller
{
    public function show(Request $request): View
    {
        $user = $this->user($request);
        $profile = PartnerProfile::query()->where('user_id', $user->id)->first();
        if ($profile === null || ! $profile->isActive()) {
            return view('client.partner.show', ['profile' => $profile, 'kinds' => PartnerKind::options()]);
        }

        $validated = $profile->validatedReferrals();
        $tier = PartnerTier::reachedWith($validated);
        $next = PartnerTier::nextAfter($validated);
        $floor = $tier->min_referrals ?? 0;

        return view('client.partner.show', [
            'profile' => $profile,
            'code' => ReferralCode::forUser($user),
            'validated' => $validated,
            'tier' => $tier,
            'next' => $next,
            'progress' => $next === null ? 100 : (int) floor(100 * ($validated - $floor) / max(1, $next->min_referrals - $floor)),
            'signups' => Referral::query()->where('referrer_id', $user->id)->where('status', '!=', ReferralStatus::Rejected->value)->count(),
            'earnings' => (int) RewardGrant::query()->where('user_id', $user->id)->whereNotNull('referral_id')
                ->whereIn('status', [RewardGrantStatus::Acquired->value, RewardGrantStatus::Used->value, RewardGrantStatus::Expired->value])->sum('amount'),
            'tiers' => PartnerTier::query()->orderBy('min_referrals')->get(),
            'materials' => PartnerMaterial::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function apply(Request $request, RequestPartnership $requestPartnership): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'organization' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::enum(PartnerKind::class)],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyAsked = PartnerProfile::query()->where('user_id', $user->id)->exists();
        $profile = $requestPartnership($user, $data);
        if (! $alreadyAsked) {
            Notification::send(User::role(Role::ADMIN)->get(), new PartnerRequested($profile));
        }

        return redirect()->route('client.partner')->with('status', __('partners.applied'));
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
