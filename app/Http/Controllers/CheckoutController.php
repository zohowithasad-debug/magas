<?php

namespace App\Http\Controllers;

use App\Models\{Ad, Order, Product};
use App\Payments\PaymentManager;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    /** Review step before paying. A GET, so logging in first brings the buyer back here. */
    public function show(Request $request, Product $product)
    {
        abort_unless($product->active, 404);

        return view('checkout.confirm', ['product' => $product, 'ad' => $this->adFor($request, $product)]);
    }

    public function store(Request $request, Product $product)
    {
        abort_unless($product->active, 404);
        $ad = $this->adFor($request, $product);

        // The price always comes from the product row. Nothing the browser sends can change it.
        $order = Order::firstOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $product->id, 'status' => 'pending',
             'orderable_type' => $ad ? Ad::class : null, 'orderable_id' => $ad?->id],
            ['amount_cents' => $product->price_cents, 'currency' => $product->currency, 'gateway' => config('payments.driver')],
        );
        $order->payments()->firstOrCreate(['event' => 'created'], ['gateway' => $order->gateway, 'amount_cents' => $order->amount_cents]);

        return redirect(PaymentManager::driver($order->gateway)->checkoutUrl($order));
    }

    private function adFor(Request $request, Product $product): ?Ad
    {
        if ($product->kind !== 'listing') {
            return null;
        }
        $id = $request->validate(['ad' => 'required|integer'])['ad'];

        // Only your own SME listing can be paid for.
        return Ad::where('user_id', $request->user()->id)->where('type', 'sme')->findOrFail($id);
    }
}
