@php
    $page = config('content.listing_pages.'.$type);
    $isPro = in_array($type, ['pro_standard', 'pro_premium']);
    $cols = $type === 'sme' ? 'lg:grid-cols-4' : 'lg:grid-cols-3';
    $span = $type === 'sme' ? 'lg:col-span-4' : 'lg:col-span-3';
    $perRow = $type === 'sme' ? 4 : 3;
    $remainder = $ads->count() % $perRow;
    // Written out in full so Tailwind keeps them: how many empty cells the last row has on wide screens.
    $fillSpan = [4 => [1 => 'lg:col-span-3', 2 => 'lg:col-span-2', 3 => 'lg:col-span-1'], 3 => [1 => 'lg:col-span-2', 2 => 'lg:col-span-1']][$perRow][$remainder] ?? null;
    $fillsTwoColumns = $ads->count() % 2 !== 0;
@endphp
<x-public-layout :title="$page['title']" :description="\Illuminate\Support\Str::limit($page['paras'][0] ?? '', 150)" :robots="$robots">
    <x-ui.breadcrumb :items="[['Home', url('/')], [$title, null]]" />
    <x-ui.page-hero :page="$page" />

    <h2 class="mt-8 text-center text-display-md">{{ $page['list_heading'] }}</h2>

    {{-- Filters: always visible on large screens, behind a button on phones --}}
    <form method="get" action="{{ url()->current() }}#results" role="search" aria-label="Filter {{ $title }}" class="mt-4"
          x-data="{ open: {{ count($filters) ? 'true' : 'false' }}, states: [], async load(slug) { this.states = slug ? await (await fetch('{{ url('locations') }}/' + slug + '/states')).json() : [] }, init() { this.load(@js(request('country'))) } }">
        @if (request('sort'))<input type="hidden" name="sort" value="{{ $sort }}">@endif
        <button type="button" class="btn btn-secondary w-full lg:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="filter-fields">
            <x-ui.icon name="search" class="size-4" />Filters @if (count($filters))<span class="rounded-full bg-brand-500 px-2 text-xs text-white">{{ count($filters) }}</span>@endif
        </button>
        <div id="filter-fields" :class="open ? 'grid' : 'hidden lg:grid'" class="panel mt-3 grid-cols-1 gap-3 p-3 sm:grid-cols-2 lg:mt-0 lg:grid-cols-6">
            <label class="sr-only" for="f-q">Keyword</label>
            <div class="relative"><x-ui.icon name="search" class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" /><input id="f-q" name="q" value="{{ request('q') }}" placeholder="Keyword" class="field !ps-9"></div>
            <label class="sr-only" for="f-category">Service type</label>
            <select id="f-category" name="category" class="field"><option value="">Service type</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach</select>
            <label class="sr-only" for="f-industry">Industry</label>
            <select id="f-industry" name="industry" class="field"><option value="">Industry</option>@foreach ($industries as $i)<option value="{{ $i->slug }}" @selected(request('industry') === $i->slug)>{{ $i->name }}</option>@endforeach</select>
            <label class="sr-only" for="f-country">Service country</label>
            <select id="f-country" name="country" class="field" @change="load($event.target.value)"><option value="">Service country</option>@foreach ($countries as $c)<option value="{{ $c->slug }}" @selected(request('country') === $c->slug)>{{ $c->name }}</option>@endforeach</select>
            <label class="sr-only" for="f-state">Service location</label>
            <select id="f-state" name="state" class="field"><option value="">Service location</option><template x-for="s in states" :key="s.slug"><option :value="s.slug" x-text="s.name" :selected="s.slug === @js(request('state'))"></option></template></select>
            <x-ui.button type="submit">Search</x-ui.button>
        </div>
    </form>

    <x-ui.active-filters :filters="$filters" />

    <x-ui.results-bar :paginator="$ads" :sorts="$sorts" :sort="$sort">
        @if ($isPro)<x-ui.button variant="ghost" size="sm" :href="url('checkout/premium-plan')">Upgrade to Premium</x-ui.button>@endif
        <x-ui.button size="sm" :href="route('dashboard.ads.create', ['type' => $type])">{{ $page['post'] }}</x-ui.button>
    </x-ui.results-bar>

    <div class="mt-5 grid gap-5 sm:grid-cols-2 {{ $cols }}">
        @forelse ($ads as $ad)
            <x-ui.listing-card :ad="$ad" :index="$loop->index" />
        @empty
            <div class="sm:col-span-2 {{ $span }}">
                <x-ui.empty-state title="No results match your search">
                    @if ($filters)Try removing a filter above, or <a class="font-semibold text-brand-700 underline" href="{{ url()->current() }}#results">clear them all</a>.@else Nothing has been posted here yet. Be the first to post.@endif
                </x-ui.empty-state>
            </div>
        @endforelse
        @if ($ads->count() > 0 && ($fillSpan || $fillsTwoColumns))
            {{-- Fills the empty cells in the last row, so the grid never ends with a gap. --}}
            <div class="hidden {{ $fillsTwoColumns ? 'sm:block' : '' }} {{ $fillSpan ? 'lg:block '.$fillSpan : 'lg:hidden' }}" data-reveal>
                <div class="band-dark flex h-full min-h-56 flex-col items-start justify-center gap-4 rounded-panel p-7 text-white">
                    <span class="flex size-12 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon name="megaphone" class="size-6" /></span>
                    <h3 class="font-display text-display-md !text-white">Want to be listed here?</h3>
                    <p class="max-w-prose text-sm leading-6 text-ink-200">Get found by buyers and partners across India and the GCC.</p>
                    <x-ui.button :href="route('dashboard.ads.create', ['type' => $type])">{{ $page['post'] }}<x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
                </div>
            </div>
        @endif
    </div>
    <div class="mt-8">{{ $ads->links() }}</div>

    <x-ui.seo-text :page="$page" />
</x-public-layout>
