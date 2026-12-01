<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;

class OpportunityController extends Controller
{
    public const SORTS = ['newest' => 'Newest', 'views' => 'Most viewed'];

    public function index(\Illuminate\Http\Request $request)
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'newest';
        $industries = \App\Models\Industry::orderBy('name')->get();
        $countries = \App\Models\Country::orderBy('name')->get();

        $items = Opportunity::with(['category', 'industry', 'country'])->where('status', 'published')
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%$term%"))
            ->when($request->industry, fn ($q, $slug) => $q->whereHas('industry', fn ($i) => $i->where('slug', $slug)))
            ->when($request->country, fn ($q, $slug) => $q->whereHas('country', fn ($c) => $c->where('slug', $slug)))
            ->when($sort === 'views', fn ($q) => $q->orderByDesc('views'))
            ->latest()->orderByDesc('id')->paginate(12)->withQueryString();

        $names = ['q' => ['Keyword', null], 'industry' => ['Industry', $industries->pluck('name', 'slug')], 'country' => ['Country', $countries->pluck('name', 'slug')]];
        $filters = [];
        foreach ($names as $param => [$label, $map]) {
            $value = $request->query($param);
            if (is_string($value) && $value !== '' && ($shown = $map ? ($map[$value] ?? null) : $value) !== null) {
                $filters[] = [$label.': '.$shown, $request->fullUrlWithoutQuery([$param, 'page'])];
            }
        }

        return view('opportunities.index', [
            'items' => $items, 'title' => 'Opportunities', 'industries' => $industries, 'countries' => $countries,
            'sort' => $sort, 'sorts' => self::SORTS, 'filters' => $filters,
            'robots' => ($request->anyFilled(['q', 'industry', 'country']) || $request->has('sort')) ? 'noindex,follow' : null,
        ]);
    }

    public function show(Opportunity $opportunity)
    {
        $related = Opportunity::with(['industry', 'country'])
            ->whereKeyNot($opportunity->id)
            ->where(fn ($query) => $query->where('industry_id', $opportunity->industry_id)->orWhere('country_id', $opportunity->country_id))
            ->latest()
            ->limit(3)
            ->get();

        return view('opportunities.show', [
            'item' => $opportunity->load(['category', 'industry', 'country']),
            'related' => $related,
            'title' => $opportunity->title,
        ]);
    }
}
