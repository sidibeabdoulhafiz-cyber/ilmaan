<?php

return [
    // fake (sandbox, default outside production) or saspay (phase 1, once keys are provided — Q01).
    'default' => env('PAYMENT_GATEWAY', 'fake'),

    'fake' => [
        'webhook_secret' => env('FAKE_GATEWAY_SECRET', 'local-fake-gateway-secret'),
    ],

    'saspay' => [
        'base_url' => env('SASPAY_BASE_URL', 'https://sandbox-api.saspay.me/api/v1'),
        'api_key' => env('SASPAY_API_KEY'),
        'webhook_secret' => env('SASPAY_WEBHOOK_SECRET'),
        'timeout' => 20,
        // Origin of the hosted checkout_url (example in the OpenAPI specification); comma-separated in env.
        'checkout_origins' => explode(',', (string) env('SASPAY_CHECKOUT_ORIGINS', 'https://pay.saspay.me')),
    ],

    'currency' => 'XOF',
];
