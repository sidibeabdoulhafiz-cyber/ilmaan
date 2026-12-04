<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaymentWebhook;
use App\Models\PaymentEvent;
use App\Services\Payments\GatewayManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** Receives provider notifications: signature checked on the raw body, logged once, processed in the background. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, GatewayManager $gateways, string $gateway): JsonResponse
    {
        try {
            $driver = $gateways->get($gateway);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        $rawBody = $request->getContent();
        $headers = [];
        foreach (['x-webhook-signature', 'x-webhook-timestamp', 'x-webhook-event'] as $name) {
            $headers[$name] = $request->headers->get($name);
        }

        $event = $driver->parseWebhook($rawBody, $headers);
        if ($event === null) {
            logger()->warning('payment webhook rejected', ['gateway' => $gateway, 'ip' => $request->ip()]);

            return response()->json(['message' => 'invalid signature'], 401);
        }

        try {
            $logged = PaymentEvent::query()->create([
                'gateway' => $driver->name(),
                'event' => mb_substr($event->event, 0, 60),
                'event_key' => mb_substr($event->eventKey, 0, 190),
                'signature_valid' => true,
                'payload' => $rawBody,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'duplicate']);
        }

        if (str_starts_with($event->event, 'transaction.')) {
            ProcessPaymentWebhook::dispatch($logged->id, $driver->name(), $event->paymentId, $event->sessionId, $event->invoiceReference);
        } else {
            $logged->forceFill(['processed_at' => now()])->save();
        }

        return response()->json(['message' => 'ok']);
    }
}
