<?php

namespace App\Http\Controllers\Client;

use App\Actions\Emailing\RecordConsent;
use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CDC 13: the client chooses whether to receive messages, and on which topics. */
class PreferencesController extends Controller
{
    public const OFFERS = 'offers';

    public function show(Request $request): View
    {
        return view('client.preferences.show', ['user' => $this->user($request), 'topics' => $this->topics()]);
    }

    public function update(Request $request, RecordConsent $consent): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'email_consent' => ['nullable', 'boolean'],
            'topics' => ['nullable', 'array'],
            'topics.*' => ['string', Rule::in(array_keys($this->topics()))],
        ]);

        $consent($user, (bool) ($data['email_consent'] ?? false), 'preferences', $request->ip());
        $user->forceFill(['topics' => array_values($data['topics'] ?? [])])->save();

        return redirect()->route('client.preferences')->with('status', __('client.preferences_saved'));
    }

    /** @return array<string, string> entity slugs (sites open or coming soon) and offers */
    private function topics(): array
    {
        return Entity::query()->where('is_portal', false)->orderBy('sort_order')->pluck('name', 'slug')->all()
            + [self::OFFERS => __('client.topic_offers')];
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
