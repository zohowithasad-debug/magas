<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\{Ad, Category, City, Country, State};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = in_array($request->query('status'), ['published', 'pending', 'rejected'], true) ? $request->query('status') : 'all';

        return view('dashboard.ads.index', [
            'status' => $status,
            'counts' => $user->ads()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'ads' => $user->ads()->withCount('enquiries')
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', "%$term%"))
                ->latest()->paginate(10)->withQueryString(),
            'unread' => $user->unreadEnquiryCount(),
        ]);
    }

    public function create()
    {
        return view('dashboard.ads.form', $this->formData(new Ad(['type' => in_array(request('type'), ['sme', 'classified', 'job', 'pro_standard']) ? request('type') : 'classified'])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $request->user()->ads()->create($data + [
            'slug' => $this->slugFor($data['title']),
            'status' => 'pending', // admin approves before it goes public
        ]);

        return redirect()->route('dashboard.ads.index')->with('status', 'Listing submitted for review.');
    }

    public function edit(Ad $ad)
    {
        $this->authorizeOwner($ad);

        return view('dashboard.ads.form', $this->formData($ad));
    }

    public function update(Request $request, Ad $ad)
    {
        $this->authorizeOwner($ad);
        $data = $this->validated($request);
        $ad->update($data + ['slug' => $this->slugFor($data['title']), 'status' => 'pending']);

        return redirect()->route('dashboard.ads.index')->with('status', 'Listing updated and sent for review.');
    }

    public function destroy(Ad $ad)
    {
        $this->authorizeOwner($ad);
        $ad->delete();

        return back()->with('status', 'Listing deleted.');
    }

    // JSON for dependent dropdowns (same idea as the live site's get-city-by-state).
    public function states(Country $country) { return $country->states()->orderBy('name')->get(['id', 'name']); }
    public function cities(State $state) { return $state->cities()->orderBy('name')->get(['id', 'name']); }

    private function slugFor(string $title): string
    {
        return Str::slug($title) ?: 'listing';
    }

    private function authorizeOwner(Ad $ad): void
    {
        abort_unless($ad->user_id === auth()->id(), 403);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:sme,classified,job,pro_standard',
            'category_id' => 'nullable|exists:categories,id',
            'country_id' => 'required|exists:countries,id',
            'state_id' => 'nullable|exists:states,id',
            'city_id' => 'nullable|exists:cities,id',
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:5000',
            'contact_email' => 'nullable|email|max:190',
            'contact_phone' => 'nullable|string|max:40',
            'website' => 'nullable|url|max:190',
        ]);
    }

    private function formData(Ad $ad): array
    {
        return [
            'ad' => $ad,
            'categories' => Category::orderBy('name')->get(),
            'countries' => Country::orderBy('name')->get(),
            'states' => $ad->country_id ? State::where('country_id', $ad->country_id)->orderBy('name')->get() : collect(),
            'cities' => $ad->state_id ? City::where('state_id', $ad->state_id)->orderBy('name')->get() : collect(),
        ];
    }
}
