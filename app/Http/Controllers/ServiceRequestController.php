<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequestRequest;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function create(): View
    {
        return view('pages.request-service', ['serviceTypes' => config('content.service_types')]);
    }

    public function store(ServiceRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Documents go to the private disk. Only the admin download route can read them.
        $files = collect(['id_proof', 'brochure'])
            ->filter(fn (string $field) => $request->hasFile($field))
            ->mapWithKeys(fn (string $field) => [$field => $request->file($field)->store('service-requests')]);

        Lead::create([
            'name' => $data['contact_name'],
            'email' => $data['email'],
            'phone' => $data['mobile'],
            'message' => $data['scope'],
            'source' => 'service_request',
            'details' => [
                'answers' => array_filter([
                    'Service type' => $data['service_type'],
                    'Legal name of entity' => $data['legal_name'],
                    'Company address' => $data['address'],
                    'City' => $data['city'],
                    'Pin code' => $data['pin_code'],
                    'Place of delivery' => $data['delivery_place'],
                    'Budget (USD)' => $data['budget'],
                    'Timeline of delivery' => $data['timeline'],
                    'Authorised signatory' => $data['signatory'],
                    'Affiliate code' => $data['affiliate_code'] ?? null,
                    'Facebook' => $data['facebook'] ?? null,
                    'LinkedIn' => $data['linkedin'] ?? null,
                ]),
                'files' => $files->all(),
            ],
        ]);

        return to_route('service-request.create')->with('status', 'Thanks. Your service request has been sent, we will get back to you shortly.');
    }
}
