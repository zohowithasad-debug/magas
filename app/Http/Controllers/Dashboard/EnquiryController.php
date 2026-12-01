<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

/** The listing owner's inbox: enquiries sent about their own listings, and nobody else's. */
class EnquiryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'all' ? 'all' : 'unread';

        return view('dashboard.enquiries.index', [
            'filter' => $filter,
            'enquiries' => $user->receivedEnquiries()->with('leadable')
                ->when($filter === 'unread', fn ($q) => $q->whereNull('owner_read_at'))
                ->latest()->paginate(15)->withQueryString(),
            'unread' => $user->unreadEnquiryCount(),
        ]);
    }

    public function toggle(Request $request, Lead $lead)
    {
        $lead = $this->owned($request, $lead);
        $lead->update(['owner_read_at' => $lead->owner_read_at ? null : now()]);

        // The page updates itself and only needs the truth back. Without JavaScript this is still a plain redirect.
        if ($request->wantsJson()) {
            return response()->json(['read' => $lead->owner_read_at !== null, 'unread' => $request->user()->unreadEnquiryCount()]);
        }

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->receivedEnquiries()->whereNull('owner_read_at')->update(['owner_read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json(['unread' => 0]);
        }

        return back()->with('status', 'All enquiries marked as read.');
    }

    private function owned(Request $request, Lead $lead): Lead
    {
        // 404, not 403: do not reveal that someone else's enquiry exists
        abort_unless($request->user()->receivedEnquiries()->whereKey($lead->id)->exists(), 404);

        return $lead;
    }
}
