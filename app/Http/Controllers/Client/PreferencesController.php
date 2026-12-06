<?php

namespace App\Http\Controllers\Client;

use App\Actions\Emailing\RecordConsent;
use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\SmsSettings;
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
        $user = $this->user($request);

        return view('client.preferences.show', [
            'user' => $user,
            'topics' => $this->topics(),
            'pushTopics' => PushSubscription::topicOptions(),
            // Topics of the devices already subscribed (the same on all of them); by default all.
            'chosenPushTopics' => PushSubscription::query()->where('user_id', $user->id)->latest('id')->value('topics') ?? PushSubscription::TOPICS,
            'deviceCount' => PushSubscription::query()->where('user_id', $user->id)->count(),
            'smsOffered' => SmsSettings::enabled() && filled($user->phone),
        ]);
    }

    public function update(Request $request, RecordConsent $consent): RedirectResponse
    {
        $user = $this->user($request);
        $data = $request->validate([
            'email_consent' => ['nullable', 'boolean'],
            'sms_consent' => ['nullable', 'boolean'],
            'topics' => ['nullable', 'array'],
            'topics.*' => ['string', Rule::in(array_keys($this->topics()))],
            'push_topics' => ['nullable', 'array'],
            'push_topics.*' => ['string', Rule::in(PushSubscription::TOPICS)],
        ]);

        $consent($user, (bool) ($data['email_consent'] ?? false), 'preferences', $request->ip());
        if (SmsSettings::enabled() && filled($user->phone)) {
            $consent($user, (bool) ($data['sms_consent'] ?? false), 'preferences', $request->ip(), 'sms');
        }
        $user->forceFill(['topics' => array_values($data['topics'] ?? [])])->save();
        if ($request->has('push_topics_shown')) {
            $pushTopics = array_values(array_unique($data['push_topics'] ?? []));
            // No topic left: the devices are unsubscribed, as with the one-gesture button.
            if ($pushTopics === []) {
                if (PushSubscription::query()->where('user_id', $user->id)->delete() > 0) {
                    $consent($user, false, 'preferences', $request->ip(), 'push');
                }
            } else {
                PushSubscription::query()->where('user_id', $user->id)->update(['topics' => json_encode($pushTopics)]);
            }
        }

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
