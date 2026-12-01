<?php

namespace App\Payments;

use App\Models\Order;

/**
 * One class per payment provider (Stripe, Razorpay, PayTabs, ...). The rest of the app only
 * talks to this interface, so changing provider never touches checkout, billing or fulfilment.
 */
interface Gateway
{
    public function name(): string;

    /** Where to send the buyer to pay for this order. */
    public function checkoutUrl(Order $order): string;
}
