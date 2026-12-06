<?php

namespace App\Http\Controllers;

use App\Actions\Emailing\RecordConsent;
use App\Models\EmailRecipient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** CDC 13.1: opens, clicks and unsubscribe, from the campaign email (no sign-in needed). */
class EmailTrackingController extends Controller
{
    public function open(string $token): Response
    {
        EmailRecipient::query()->where('token', $token)->whereNull('opened_at')->update(['opened_at' => now()]);

        return response(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200, [
            'Content-Type' => 'image/gif', 'Cache-Control' => 'no-store',
        ]);
    }

    /** Signed: only links written in the email lead anywhere (no open redirect). */
    public function click(Request $request, string $token): RedirectResponse
    {
        $url = (string) $request->query('url');
        abort_unless(preg_match('#^https?://#i', $url) === 1, 404);

        $recipient = EmailRecipient::query()->where('token', $token)->first();
        if ($recipient !== null && $recipient->clicked_at === null) {
            $recipient->forceFill(['clicked_at' => now(), 'opened_at' => $recipient->opened_at ?? now()])->save();
        }

        return redirect()->away($url);
    }

    public function unsubscribeForm(string $token): View
    {
        $recipient = EmailRecipient::query()->where('token', $token)->with('user')->firstOrFail();

        return view('emails.unsubscribe', ['token' => $token, 'done' => ! $recipient->user->email_consent]);
    }

    public function unsubscribe(Request $request, string $token, RecordConsent $consent): View
    {
        $recipient = EmailRecipient::query()->where('token', $token)->with('user')->firstOrFail();
        $consent($recipient->user, false, 'unsubscribe_link', $request->ip());
        $recipient->forceFill(['unsubscribed_at' => $recipient->unsubscribed_at ?? now()])->save();

        return view('emails.unsubscribe', ['token' => $token, 'done' => true]);
    }
}
