<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Brief;
use App\Models\Consent;
use App\Models\CreditLedgerEntry;
use App\Models\Enrollment;
use App\Models\FormSubmission;
use App\Models\Invoice;
use App\Models\PortfolioReaction;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Role;
use App\Models\User;
use App\Notifications\DataDeletionRequested;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * CDC 4 and 15: the client's profile (bottom bar « Profil »): details, password, copy of their data and deletion request (D060).
 * The e-mail address is the sign-in identifier: changing it goes through the team, so a stolen session cannot take the account.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('client.profile.show', ['user' => $this->user($request)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:'.Phone::PATTERN, Rule::unique(User::class)->ignore($user->id)],
        ]);
        $user->forceFill($data)->save();

        return back()->with('status', __('client.profile_saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);
        $user->forceFill(['password' => Hash::make((string) $request->input('password'))])->save();

        // Other devices are signed out; this one stays signed in.
        Auth::guard('web')->logoutOtherDevices((string) $request->input('password'));
        $request->session()->regenerate();

        return back()->with('status', __('client.password_changed'));
    }

    /** A readable copy of everything the account holds (CDC 15 « export sur demande »). */
    public function export(Request $request): Response
    {
        $user = $this->user($request);
        $mine = fn (string $model): array => $model::query()->where('user_id', $user->id)->get()->toArray();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->only(['name', 'email', 'phone', 'created_at', 'email_verified_at', 'email_consent', 'sms_consent', 'topics', 'birth_date']),
            'briefs' => Brief::query()->where('user_id', $user->id)->with('answers')->get()->toArray(),
            'projects' => $mine(Project::class),
            'quotes' => $mine(Quote::class),
            'invoices' => $mine(Invoice::class),
            'enrollments' => $mine(Enrollment::class),
            'bookings' => $mine(Booking::class),
            'form_submissions' => $mine(FormSubmission::class),
            'favorites' => $mine(PortfolioReaction::class),
            'credit' => $mine(CreditLedgerEntry::class),
            'consents' => $mine(Consent::class),
        ];

        return response()->streamDownload(
            fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'mes-donnees-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
        );
    }

    /**
     * The request reaches the administrators, who delete or anonymise the account by hand:
     * invoices must be kept for the accounts (TODO(owner) Q54: retention period and procedure).
     */
    public function requestDeletion(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $request->validate(['current_password' => ['required', 'string', 'current_password:web']]);

        $admins = User::role(Role::ADMIN)->get();
        if ($admins->isNotEmpty() && $user->deletion_requested_at === null) {
            Notification::send($admins, new DataDeletionRequested($user));
        }
        $user->forceFill(['deletion_requested_at' => $user->deletion_requested_at ?? now()])->save();

        return back()->with('status', __('client.deletion_requested'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
