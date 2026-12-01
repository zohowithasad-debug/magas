<?php

namespace App\Services;

use App\Models\{Ad, Order, User};
use Illuminate\Support\Facades\DB;

/**
 * The only place that turns a payment into what the buyer paid for. Safe to call twice for the
 * same order (gateways retry webhooks): the second call changes nothing.
 */
class OrderFulfilment
{
    public function markPaid(Order $order, ?string $gatewayRef = null): Order
    {
        return DB::transaction(function () use ($order, $gatewayRef) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'paid') {
                return $order;                      // already fulfilled: do nothing
            }

            $product = $order->product;
            $from = now();
            $expires = null;

            if ($product->kind === 'plan') {
                $user = User::whereKey($order->user_id)->lockForUpdate()->firstOrFail();
                // Renewing the same plan extends from its current end, otherwise starts now.
                $base = ($user->plan === $product->plan && $user->plan_expires_at?->isFuture()) ? $user->plan_expires_at : $from;
                $expires = $base->copy()->addMonths($product->period_months);
                // forceFill on purpose: plan is not mass-assignable, so no form can ever set it.
                $user->forceFill(['plan' => $product->plan, 'plan_expires_at' => $expires])->save();
            } elseif ($order->orderable instanceof Ad) {
                $ad = $order->orderable;
                $base = $ad->paid_until?->isFuture() ? $ad->paid_until : $from;
                $expires = $base->copy()->addMonths($product->period_months);
                $ad->update(['paid_until' => $expires]);
            }

            $order->update(['status' => 'paid', 'paid_at' => $from, 'expires_at' => $expires, 'gateway_ref' => $gatewayRef ?? $order->gateway_ref]);
            $order->payments()->create(['gateway' => $order->gateway, 'event' => 'paid', 'gateway_ref' => $gatewayRef, 'amount_cents' => $order->amount_cents]);

            return $order;
        });
    }

    public function markFailed(Order $order, ?string $gatewayRef = null): Order
    {
        if ($order->status === 'pending') {         // a paid order can never become failed
            $order->update(['status' => 'failed']);
            $order->payments()->create(['gateway' => $order->gateway, 'event' => 'failed', 'gateway_ref' => $gatewayRef, 'amount_cents' => $order->amount_cents]);
        }

        return $order;
    }
}
