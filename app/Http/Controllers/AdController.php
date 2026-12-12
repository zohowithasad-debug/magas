<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Country;
use App\Models\Industry;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AdController extends Controller
{
    /** Sort options for every listing page. The key is what appears in the URL. */
    public const SORTS = ['featured' => 'Featured first', 'newest' => 'Newest', 'views' => 'Most viewed'];

    /** /classifieds-general, /classifieds-jobs, the SME directory and PRO pages share this list. */
    public function index(Request $request, string $type = 'classified')
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'featured';

        $ads = Ad::published()
            ->with(['country', 'state', 'city', 'category', 'industry'])
            ->where('type', $type)
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%$term%"))
            ->when($request->category, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->country, fn ($q, $slug) => $q->whereHas('country', fn ($c) => $c->where('slug', $slug)))
            ->when($request->industry, fn ($q, $slug) => $q->whereHas('industry', fn ($i) => $i->where('slug', $slug)))
            ->when($request->state, fn ($q, $slug) => $q->whereHas('state', fn ($s) => $s->where('slug', $slug)))
            ->when($sort === 'views', fn ($q) => $q->orderByDesc('views'), fn ($q) => $sort === 'newest' ? $q : $q->orderByDesc('is_featured'))
            ->latest()->orderByDesc('id')
            ->paginate(12)->withQueryString();

        $categories = Category::orderBy('name')->get();
        $industries = Industry::orderBy('name')->get();
        $countries = Country::orderBy('name')->get();

        $filters = $this->activeFilters($request, [
            'q' => ['Keyword', null],
            'category' => ['Service type', $categories->pluck('name', 'slug')],
            'industry' => ['Industry', $industries->pluck('name', 'slug')],
            'country' => ['Country', $countries->pluck('name', 'slug')],
            'state' => ['Location', $request->state ? State::where('slug', $request->state)->pluck('name', 'slug') : collect()],
        ]);

        return view('ads.index', [
            'ads' => $ads,
            'type' => $type,
            'categories' => $categories,
            'industries' => $industries,
            'countries' => $countries,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'filters' => $filters,
            // Filtered and re-sorted pages are near-duplicates of the main one: keep them out of search results.
            'robots' => ($request->anyFilled(['q', 'category', 'industry', 'country', 'state']) || $request->has('sort')) ? 'noindex,follow' : null,
            'title' => match ($type) {
                'job' => 'Jobs', 'sme' => 'SMEs', 'pro_premium' => 'PRO Premium',
                'pro_standard' => 'PRO Standard', default => 'Classifieds',
            },
        ]);
    }

    /**
     * Turns the applied filters into [label, URL-without-this-filter] pairs for the chips.
     * Removing a country also removes its location, since a location only makes sense inside a country.
     *
     * @param  array<string, array{0: string, 1: Collection|null}>  $definitions
     * @return array<int, array{0: string, 1: string}>
     */
    private function activeFilters(Request $request, array $definitions): array
    {
        $chips = [];
        foreach ($definitions as $param => [$label, $names]) {
            $value = $request->query($param);
            if (! is_string($value) || $value === '') {
                continue;
            }
            $shown = $names ? ($names[$value] ?? null) : $value;
            if ($shown === null) {
                continue;
            }
            $remove = $param === 'country' ? ['country', 'state', 'page'] : [$param, 'page'];
            $chips[] = [$label.': '.$shown, $request->fullUrlWithoutQuery($remove)];
        }

        return $chips;
    }

    public function show(string $country, string $state, string $city, string $slug, int $id)
    {
        $ad = Ad::published()->with(['country', 'state', 'city', 'category', 'industry'])->findOrFail($id);

        // Wrong or outdated slug: send visitors to the canonical URL (SEO-safe).
        if ($ad->slug !== $slug || $ad->country->slug !== $country) {
            return redirect($ad->url(), 301);
        }
        $ad->increment('views');

        $sameType = Ad::published()->where('type', $ad->type);
        $similar = (clone $sameType)->where('id', '!=', $ad->id)->with(['country', 'state', 'city', 'category', 'industry'])
            ->orderByRaw('category_id = ? desc', [$ad->category_id])->latest()->take(3)->get();

        return view('ads.show', [
            'ad' => $ad,
            'title' => $ad->title,
            'similar' => $similar,
            'posts' => $ad->canPost() ? $ad->posts()->where('status', 'published')->latest('published_at')->take(40)->get() : collect(),
            'previous' => (clone $sameType)->where('id', '<', $ad->id)->orderByDesc('id')->with(['country', 'state', 'city'])->first(),
            'next' => (clone $sameType)->where('id', '>', $ad->id)->orderBy('id')->with(['country', 'state', 'city'])->first(),
            'isFavorite' => auth()->check() && auth()->user()->favorites()->whereKey($ad->id)->exists(),
            'myRating' => auth()->check() ? $ad->ratings()->where('user_id', auth()->id())->value('stars') : null,
        ]);
    }

    public function favorite(Ad $ad)
    {
        abort_unless($ad->status === 'published', 404);
        $result = auth()->user()->favorites()->toggle($ad->id);

        if (request()->wantsJson()) {
            return response()->json(['saved' => count($result['attached']) > 0]);
        }

        return back();
    }
}
