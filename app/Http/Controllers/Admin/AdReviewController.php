<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        return view('admin.ads.index', [
            'status' => $status,
            'ads' => Ad::with(['user', 'country', 'city', 'category'])
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->latest()->paginate(15)->withQueryString(),
            'counts' => Ad::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Ad $ad)
    {
        return view('admin.ads.show', ['ad' => $ad->load(['user', 'country', 'state', 'city', 'category'])]);
    }

    public function approve(Request $request, Ad $ad)
    {
        if ($ad->requiresPayment() && ! $ad->isPaid()) {
            return back()->withErrors(['payment' => "\"{$ad->title}\" is an SME listing and has not been paid for yet."]);
        }

        $this->review($ad, $request, 'published', null);

        return back()->with('status', "Approved: {$ad->title}");
    }

    public function reject(Request $request, Ad $ad)
    {
        $data = $request->validate(['rejection_reason' => 'required|string|max:1000']);
        $this->review($ad, $request, 'rejected', $data['rejection_reason']);

        return back()->with('status', "Rejected: {$ad->title}");
    }

    private function review(Ad $ad, Request $request, string $status, ?string $reason): void
    {
        $ad->update([
            'status' => $status,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);
        Cache::forget('sitemap.xml'); // published set changed
    }
}
