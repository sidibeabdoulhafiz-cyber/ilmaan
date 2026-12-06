<?php

namespace App\Http\Controllers\Client;

use App\Actions\Auth\CheckVerificationCode;
use App\Actions\Auth\SendVerificationCode;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The page where a new client types the code received by email. */
class EmailVerificationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);
        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('client.dashboard'));
        }
        // An account without a live code (expired, or created before) gets one on arrival.
        if (! VerificationCode::query()->where('user_id', $user->id)->where('expires_at', '>', now())->exists()) {
            app(SendVerificationCode::class)($user);
        }

        return view('auth.verify-email', ['email' => $user->email]);
    }

    public function verify(Request $request, CheckVerificationCode $check): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $this->user($request);
        if (! $user->hasVerifiedEmail()) {
            $check($user, preg_replace('/\D/', '', $data['code']) ?? '');
        }

        return redirect()->intended(route('client.dashboard'))->with('status', __('auth_ui.code_verified'));
    }

    public function resend(Request $request, SendVerificationCode $send): RedirectResponse
    {
        $user = $this->user($request);
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('client.dashboard');
        }

        return $send($user)
            ? back()->with('status', __('auth_ui.code_sent'))
            : back()->withErrors(['code' => __('auth_ui.code_too_many')]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
