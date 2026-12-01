<?php

namespace App\Payments;

use InvalidArgumentException;

class PaymentManager
{
    public static function driver(?string $name = null): Gateway
    {
        $name ??= config('payments.driver');
        $class = config("payments.drivers.$name") ?? throw new InvalidArgumentException("Unknown payment driver [$name].");

        return app($class);
    }
}
