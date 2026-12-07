<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\ServicePackage;
use App\Notifications\NewEnquiry;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function contact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'message' => 'required|string|max:3000',
            'source' => 'nullable|in:contact,api,partner',
        ]);
        Lead::create(array_merge($data, ['source' => $data['source'] ?? 'contact']));

        // The inquiry form that opens on top of a page sends in the background and just needs to know it worked.
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Thanks, we will get back to you shortly.']);
        }

        return back()->with('status', 'Thanks, we will get back to you shortly.');
    }

    /** Enquiry about a specific listing or opportunity. */
    public function enquiry(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:ad,opportunity,package',
            'source' => 'nullable|in:enquiry,report',
            'id' => 'required|integer',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'message' => 'required|string|max:3000',
        ]);
        $target = match ($data['type']) {
            'ad' => Ad::published()->findOrFail($data['id']),
            'opportunity' => Opportunity::findOrFail($data['id']),
            'package' => ServicePackage::findOrFail($data['id']),
        };

        $lead = $target->leads()->create([
            'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'] ?? null, 'message' => $data['message'], 'source' => $data['source'] ?? 'enquiry',
        ]);

        // Tell the listing owner. Reports go to the admin only, and a mail failure must never lose the enquiry.
        if (($data['source'] ?? 'enquiry') === 'enquiry' && $target instanceof Ad && $target->user) {
            try {
                $target->user->notify(new NewEnquiry($lead));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Your enquiry has been sent.']);
        }

        return back()->with('status', ($data['source'] ?? 'enquiry') === 'report' ? 'Thanks. We will review this listing.' : 'Your enquiry has been sent.');
    }
}
