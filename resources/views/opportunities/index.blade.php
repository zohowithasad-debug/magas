@php $page = config('content.listing_pages.opportunities'); @endphp
<x-public-layout :title="$page['title']" :description="\Illuminate\Support\Str::limit($page['paras'][0] ?? '', 150)" :robots="$robots">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Opportunities', null]]" />
    <x-ui.page-hero :page="$page" />

    <h2 class="mt-8 text-center text-display-md">{{ $page['list_heading'] }}</h2>
    <form method="get" action="{{ url()->current() }}#results" role="search" aria-label="Filter opportunities" class="panel mt-4 grid gap-3 p-3 sm:grid-cols-2 lg:grid-cols-4">
        @if (request('sort'))<input type="hidden" name="sort" value="{{ $sort }}">@endif
        <label class="sr-only" for="o-q">Keyword</label><div class="relative"><x-ui.icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" /><input id="o-q" name="q" value="{{ request('q') }}" placeholder="Keyword" class="field !ps-9"></div>
        <label class="sr-only" for="o-ind">Industry</label>
        <select id="o-ind" name="industry" class="field"><option value="">Select industry</option>@foreach ($industries as $i)<option value="{{ $i->slug }}" @selected(request('industry') === $i->slug)>{{ $i->name }}</option>@endforeach</select>
        <label class="sr-only" for="o-country">Service country</label>
        <select id="o-country" name="country" class="field"><option value="">Service country</option>@foreach ($countries as $c)<option value="{{ $c->slug }}" @selected(request('country') === $c->slug)>{{ $c->name }}</option>@endforeach</select>
        <div class="flex gap-2"><x-ui.button type="submit" class="flex-1">Search</x-ui.button></div>
    </form>

    <x-ui.active-filters :filters="$filters" />
    <x-ui.results-bar :paginator="$items" :sorts="$sorts" :sort="$sort"><x-ui.button size="sm" :href="route('dashboard.ads.index')">{{ $page['post'] }}</x-ui.button></x-ui.results-bar>

    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($items as $o)
            <x-ui.opportunity-card :opportunity="$o" :index="$loop->index" />
        @empty
            <div class="sm:col-span-2 lg:col-span-3"><x-ui.empty-state title="No opportunities match your search">Try removing a filter, or <a class="font-semibold text-brand-700 underline" href="{{ url()->current() }}#results">clear them all</a>.</x-ui.empty-state></div>
        @endforelse
        @if ($items->count() > 0 && ($items->count() % 3 !== 0 || $items->count() % 2 !== 0))
            {{-- Fills the empty cells in the last row, so the grid never ends with a gap. --}}
            @php
                $fillsTwoColumns = $items->count() % 2 !== 0;
                $fillsThreeColumns = $items->count() % 3 !== 0;
                $threeColumnSpan = $items->count() % 3 === 1 ? 'lg:col-span-2' : 'lg:col-span-1';
            @endphp
            <div class="hidden {{ $fillsTwoColumns ? 'sm:block' : '' }} {{ $fillsThreeColumns ? 'lg:block '.$threeColumnSpan : 'lg:hidden' }}" data-reveal>
                <div class="band-dark flex h-full min-h-64 flex-col items-start justify-center gap-4 rounded-panel p-7 text-white">
                    <span class="flex size-12 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon name="target" class="size-6" /></span>
                    <h3 class="font-display text-display-md !text-white">Have an opportunity to share?</h3>
                    <p class="max-w-prose text-sm leading-6 text-ink-200">Reach investors and buyers across India and the GCC.</p>
                    <x-ui.button :href="route('dashboard.ads.index')">{{ $page['post'] }}<x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
                </div>
            </div>
        @endif
    </div>
    <div class="mt-8">{{ $items->links() }}</div>
    <x-ui.seo-text :page="$page" />
</x-public-layout>
