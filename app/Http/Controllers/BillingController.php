<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        return view('billing.index', [
            'orders' => $request->user()->orders()->with('product')->latest()->paginate(10),
            'user' => $request->user(),
            'adBanner' => $request->user()->currentPlan() === 'standard' && file_exists(public_path(config('content.dashboard_offers.advertising.image'))) ? config('content.dashboard_offers.advertising') : null,
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return view('billing.show', ['order' => $order->load(['product', 'orderable'])]);
    }
}
