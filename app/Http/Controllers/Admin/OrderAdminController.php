<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'paid');

        return view('admin.orders.index', [
            'status' => $status,
            'orders' => Order::with(['user', 'product'])->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(20)->withQueryString(),
            'counts' => Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'revenue' => Order::where('status', 'paid')->selectRaw('currency, sum(amount_cents) as total')->groupBy('currency')->pluck('total', 'currency'),
        ]);
    }
}
