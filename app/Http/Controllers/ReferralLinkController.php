<?php

namespace App\Http\Controllers;

use App\Models\ReferralCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** CDC 11.2: one counted visit per code and visit; the code is kept and pre-filled on the sign-up form. */
class ReferralLinkController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $referralCode = ReferralCode::query()->where('code', ReferralCode::normalize($code))->where('is_active', true)->first();
        if ($referralCode === null) {
            return redirect()->route('portal');
        }

        if ($request->session()->get(ReferralCode::SESSION_KEY) !== $referralCode->code) {
            $referralCode->increment('clicks');
            $request->session()->put(ReferralCode::SESSION_KEY, $referralCode->code);
        }

        return $request->user('web') !== null ? redirect()->route('portal') : redirect()->route('register');
    }
}
