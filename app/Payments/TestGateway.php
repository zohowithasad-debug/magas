<?php

namespace App\Payments;

use App\Models\Order;

/** Local simulator with Pay and Fail buttons. Refuses to run in production. */
class TestGateway implements Gateway
{
    public function __construct()
    {
        abort_if(app()->environment('production'), 500, 'The test gateway cannot be used in production.');
    }

    public function name(): string { return 'test'; }

    public function checkoutUrl(Order $order): string
    {
        return route('pay.test', $order);
    }
}
