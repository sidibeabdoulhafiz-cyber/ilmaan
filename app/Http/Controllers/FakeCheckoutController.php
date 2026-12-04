<?php

namespace App\Http\Controllers;

use App\Services\Payments\FakeGateway;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Sandbox checkout page (never available in production): lets the team test the whole payment journey. */
class FakeCheckoutController extends Controller
{
    public function show(GatewayManager $gateways, string $session): View
    {
        return view('payments.fake-checkout', ['session' => $session, 'state' => $this->gateway($gateways, $session)->session($session)]);
    }

    public function complete(Request $request, GatewayManager $gateways, string $session): RedirectResponse
    {
        $success = $request->validate(['outcome' => ['required', 'in:success,failure']])['outcome'] === 'success';
        $webhook = $this->gateway($gateways, $session)->complete($session, $success);

        // Delivers the signed webhook through the real endpoint, exactly as a provider would.
        $server = [];
        foreach ($webhook->headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        $internal = Request::create(route('payments.webhook', 'fake', false), 'POST', [], [], [], $server + ['CONTENT_TYPE' => 'application/json'], $webhook->body);
        app(PaymentWebhookController::class)($internal, $gateways, 'fake');

        return redirect()->to($webhook->returnUrl);
    }

    private function gateway(GatewayManager $gateways, string $session): FakeGateway
    {
        abort_if(app()->isProduction(), 404);
        $gateway = $gateways->get('fake');
        abort_unless($gateway instanceof FakeGateway, 404);

        try {
            $gateway->session($session);
        } catch (GatewayException) {
            abort(404);
        }

        return $gateway;
    }
}
