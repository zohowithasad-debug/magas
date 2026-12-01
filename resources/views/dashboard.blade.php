@php
    $first = str($user->name)->before(' ');
    $maxViews = max(1, (int) $topListings->max('views'));
@endphp
<x-app-layout>
    <x-slot name="header">{{ $greeting }}, {{ $first }}</x-slot>
    <x-slot name="actions"><x-ui.button :href="route('dashboard.ads.create')"><x-ui.icon name="plus" class="size-4" />New listing</x-ui.button></x-slot>

    <div class="page space-y-6 py-6">
        <x-flash />

        @if ($attention)
            <section aria-labelledby="attention-h">
                <h2 id="attention-h" class="sr-only">Needs your attention</h2>
                <ul class="space-y-2">
                    @foreach ($attention as [$message, $label, $url])
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-panel border border-pending/30 bg-pending-soft px-4 py-3 text-sm text-ink-900">
                            <span class="flex items-center gap-2.5"><span class="size-2 shrink-0 rounded-full bg-pending" aria-hidden="true"></span>{{ $message }}</span>
                            <x-ui.button size="sm" :href="$url">{{ $label }}</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Numbers: the first card leads --}}
        <section aria-label="Summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('dashboard.enquiries.index') }}" class="panel-lift band-dark block rounded-panel p-5 text-white">
                <p class="text-sm text-ink-300">Enquiries</p>
                <p class="mt-2 flex items-baseline gap-3"><span class="font-display text-[2.75rem] font-bold leading-none tabular-nums">{{ $enquiries }}</span>
                    @if ($unread)<span class="rounded-full bg-brand-500 px-2.5 py-0.5 text-xs font-semibold">{{ $unread }} unread</span>@endif</p>
                <p class="mt-3 text-xs text-ink-300">
                    @if ($chart['change'] !== null)
                        <span class="font-semibold {{ $chart['change'] >= 0 ? 'text-verified-soft' : 'text-brand-300' }}">{{ $chart['change'] >= 0 ? '+' : '' }}{{ $chart['change'] }}%</span> vs the 14 days before
                    @else
                        {{ $chart['total'] }} in the last 14 days
                    @endif
                </p>
            </a>
            <x-ui.card :href="route('dashboard.ads.index')" lift>
                <p class="text-sm text-ink-600">Listings</p>
                <p class="mt-2 font-display text-[2.75rem] font-bold leading-none tabular-nums">{{ $totalListings }}</p>
                <p class="mt-3 text-xs text-ink-600">{{ $counts['published'] }} live, {{ $counts['pending'] }} in review{{ $counts['rejected'] ? ', '.$counts['rejected'].' rejected' : '' }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-sm text-ink-600">Views</p>
                <p class="mt-2 font-display text-[2.75rem] font-bold leading-none tabular-nums">{{ number_format($views) }}</p>
                <p class="mt-3 text-xs text-ink-600">Across all your listings, all time</p>
            </x-ui.card>
            <x-ui.card :href="route('dashboard.saved.index')" lift>
                <p class="text-sm text-ink-600">Saved listings</p>
                <p class="mt-2 font-display text-[2.75rem] font-bold leading-none tabular-nums">{{ $saved }}</p>
                <p class="mt-3 text-xs text-ink-600">Listings you bookmarked</p>
            </x-ui.card>
        </section>

        {{-- Charts --}}
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="panel min-w-0 p-5 lg:col-span-2" aria-labelledby="chart-h">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div><h2 id="chart-h" class="text-display-sm">Enquiries, last 14 days</h2><p class="text-sm text-ink-600"><span class="font-semibold tabular-nums text-ink-900">{{ $chart['total'] }}</span> received</p></div>
                    @if ($chart['change'] !== null)<span class="badge {{ $chart['change'] >= 0 ? 'badge-verified' : 'badge-brand' }}">{{ $chart['change'] >= 0 ? '+' : '' }}{{ $chart['change'] }}% vs previous 14 days</span>@endif
                </div>
                <x-ui.bar-chart :days="$chart['days']" :max="$chart['max']" class="mt-6" />
                @if ($chart['total'] === 0)<p class="mt-3 text-center text-sm text-ink-500">No enquiries yet. They appear here as soon as someone writes to you.</p>@endif
            </section>

            <section class="panel min-w-0 p-5" aria-labelledby="status-h">
                <h2 id="status-h" class="text-display-sm">Listing status</h2>
                @if ($totalListings === 0)
                    <x-ui.empty-state class="mt-4" title="No listings yet" action="Post a listing" :href="route('dashboard.ads.create')" />
                @else
                    <x-ui.donut class="mt-5 flex-col items-start sm:flex-row sm:items-center lg:flex-col lg:items-start xl:flex-row xl:items-center" label="Listings" :total="$totalListings"
                        :parts="[['Live', $counts['published'], 'stroke-verified', 'bg-verified'], ['In review', $counts['pending'], 'stroke-amber-500', 'bg-amber-500'], ['Rejected', $counts['rejected'], 'stroke-brand-500', 'bg-brand-500']]" />
                @endif
            </section>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="min-w-0 lg:col-span-2" aria-labelledby="recent-h">
                <div class="panel">
                    <div class="flex items-center justify-between px-5 pt-5"><h2 id="recent-h" class="text-display-sm">Recent enquiries</h2><x-ui.button variant="ghost" size="sm" :href="route('dashboard.enquiries.index', ['filter' => 'all'])">See all</x-ui.button></div>
                    @if ($recent->isEmpty())
                        <x-ui.empty-state class="m-5" title="No enquiries yet" action="Post a listing" :href="route('dashboard.ads.create')">When someone uses the enquiry form on one of your listings, it appears here and we email you.</x-ui.empty-state>
                    @else
                        <ul class="mt-2 divide-y divide-ink-100">
                            @foreach ($recent as $e)
                                <li><a href="{{ route('dashboard.enquiries.index', ['filter' => 'all']) }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors duration-150 hover:bg-ink-50">
                                    <x-ui.monogram :name="$e->name" class="size-10 text-sm !rounded-full" />
                                    <span class="min-w-0 flex-1"><span class="block truncate text-sm"><strong>{{ $e->name }}</strong> <span class="text-ink-500">about {{ $e->leadable?->title }}</span></span><span class="block truncate text-sm text-ink-600">{{ $e->message }}</span></span>
                                    <span class="flex shrink-0 flex-col items-end gap-1"><span class="text-xs text-ink-500">{{ $e->created_at->diffForHumans(null, true) }}</span>@unless ($e->owner_read_at)<span class="badge badge-brand">New</span>@endunless</span>
                                </a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <section class="panel min-w-0 p-5" aria-labelledby="top-h">
                <h2 id="top-h" class="text-display-sm">Top listings by views</h2>
                @if ($topListings->isEmpty())
                    <p class="mt-4 text-sm text-ink-600">Live listings and their views appear here.</p>
                @else
                    <ol class="mt-5 space-y-4">
                        @foreach ($topListings as $ad)
                            <li>
                                <div class="flex items-baseline justify-between gap-3 text-sm"><a href="{{ $ad->url() }}" class="truncate font-medium text-ink-900 hover:underline">{{ $ad->title }}</a><span class="shrink-0 tabular-nums text-ink-700">{{ number_format($ad->views) }}</span></div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-ink-100" role="img" aria-label="{{ number_format($ad->views) }} views"><div class="h-full rounded-full bg-ink-900" style="width: {{ max(4, round($ad->views / $maxViews * 100)) }}%"></div></div>
                                <p class="mt-1 text-xs text-ink-500">{{ $ad->enquiries_count }} {{ \Illuminate\Support\Str::plural('enquiry', $ad->enquiries_count) }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        @if ($adBanner)
            <a href="{{ url('advertising-products') }}" class="panel panel-lift block overflow-hidden" aria-label="Advertise on the MAGAS homepage. See advertising plans.">
                <img src="{{ asset($adBanner['image']) }}" width="{{ $adBanner['w'] }}" height="{{ $adBanner['h'] }}" alt="{{ $adBanner['alt'] }}" loading="lazy" decoding="async" class="h-auto w-full">
            </a>
        @endif

        @if ($serviceOffers)
            <section aria-labelledby="offers-h">
                <div class="flex items-end justify-between gap-3"><h2 id="offers-h" class="text-display-sm">Services you may need</h2><x-ui.button variant="ghost" size="sm" :href="url('services-ala-cart')">All services</x-ui.button></div>
                <ul class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($serviceOffers as $o)
                        <li class="panel flex flex-col overflow-hidden">
                            <a href="{{ url($o['slug']) }}" class="block" tabindex="-1" aria-hidden="true">
                                <img src="{{ asset($o['image']) }}" width="{{ $o['w'] }}" height="{{ $o['h'] }}" alt="" loading="lazy" decoding="async" class="aspect-[1280/376] w-full object-cover">
                            </a>
                            <div class="flex flex-1 flex-col p-4">
                                <h3 class="font-display text-display-sm"><a href="{{ url($o['slug']) }}" class="hover:underline">{{ $o['title'] }}</a></h3>
                                <p class="mt-1 line-clamp-2 flex-1 text-sm text-ink-600">{{ $o['text'] }}</p>
                                <x-ui.button variant="secondary" size="sm" :href="url('contact-us?service='.urlencode($o['title']))" class="mt-3 self-start">Request this service</x-ui.button>
                            </div>
                            <span class="sr-only">{{ $o['alt'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($totalListings === 0)
            <section class="band-dark rounded-panel p-6 text-white sm:p-8" aria-labelledby="start-h">
                <h2 id="start-h" class="font-display text-display-md text-white">Get started</h2>
                <ol class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach ([['Post your first listing', 'Classifieds, jobs and PRO Standard profiles are free.', route('dashboard.ads.create'), 'Post a listing'], ['Choose a plan', 'Premium and Elite unlock paid listings and more.', url('advertising-products'), 'Compare plans'], ['Wait for review', 'We check every new listing before it goes public.', null, null]] as $i => [$t, $d, $u, $l])
                        <li class="rounded-panel bg-ink-800 p-4"><span class="font-display text-display-md text-brand-400">{{ $i + 1 }}</span><p class="mt-1 font-semibold">{{ $t }}</p><p class="mt-1 text-sm text-ink-300">{{ $d }}</p>@if ($u)<x-ui.button size="sm" :href="$u" class="mt-3">{{ $l }}</x-ui.button>@endif</li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
</x-app-layout>
