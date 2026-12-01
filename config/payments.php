<?php

return [
    // Which gateway takes the money. 'test' is a local-only simulator: it never runs in production.
    'driver' => env('PAYMENT_DRIVER', 'test'),
    'currency' => 'USD',
    'drivers' => [
        'test' => App\Payments\TestGateway::class,
        // 'stripe' => App\Payments\StripeGateway::class,   // add when the client picks a provider
    ],
];
