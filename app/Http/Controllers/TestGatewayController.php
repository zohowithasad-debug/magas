<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderFulfilment;
use Illuminate\Support\Str;

/** Pages of the local payment simulator. Not routed in production. */
class TestGatewayController extends Controller
{
    public function show(Order $order)
    {
        $this->owned($order);
        if ($order->status !== 'pending') {
            return redirect()->route('billing.show', $order);
        }

        return view('checkout.test-gateway', ['order' => $order->load('product')]);
    }

    public function pay(Order $order, OrderFulfilment $fulfil)
    {
        $this->owned($order);
        $fulfil->markPaid($order, 'test_'.Str::lower(Str::random(12)));

        return redirect()->route('billing.show', $order)->with('status', 'Payment received.');
    }

    public function fail(Order $order, OrderFulfilment $fulfil)
    {
        $this->owned($order);
        $fulfil->markFailed($order, 'test_declined');

        return redirect()->route('billing.show', $order)->with('status', 'The payment did not go through.');
    }

    private function owned(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 404);
    }
}
