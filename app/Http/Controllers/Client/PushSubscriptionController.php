<?php

namespace App\Http\Controllers\Client;

use App\Actions\Emailing\RecordConsent;
use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** CDC 13, 13.2: the browser's push subscription, created after the client says yes and removed in one gesture. */
class PushSubscriptionController extends Controller
{
    public function store(Request $request, RecordConsent $consent): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'url:https', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PushSubscription::isPushServiceUrl((string) $value)) {
                    $fail(__('client.push_unsupported'));
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'contentEncoding' => ['nullable', Rule::in(['aes128gcm', 'aesgcm'])],
            'topics' => ['required', 'array', 'min:1'],
            'topics.*' => ['string', Rule::in(PushSubscription::TOPICS)],
        ]);

        $hash = PushSubscription::hashEndpoint($data['endpoint']);
        // A browser belongs to whoever is signed in on it now.
        PushSubscription::query()->updateOrCreate(['endpoint_hash' => $hash], [
            'user_id' => $user->id,
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'topics' => array_values(array_unique($data['topics'])),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
        $consent($user, true, 'push_prompt', $request->ip(), 'push');

        return response()->json(['message' => __('client.push_enabled')], 201);
    }

    public function destroy(Request $request, RecordConsent $consent): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);

        $deleted = PushSubscription::query()->where('user_id', $user->id)
            ->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))->delete();
        if ($deleted > 0) {
            $consent($user, false, 'push_settings', $request->ip(), 'push');
        }

        return response()->json(['message' => __('client.push_disabled')]);
    }
}
