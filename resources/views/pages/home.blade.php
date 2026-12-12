@php
    // B is the wireframe layout (the real home page). A, at /home-classic, is the earlier single column, kept so the two can be compared.
    $wireframe = ($layout ?? 'wireframe') === 'wireframe';
    $content = config('content');
    $slides = $content['slides'];
    $services = [
        "API's and tools" => [['MAGAS SaaS', 'cpu', 'solutions', 'New'], ['VAT analysis', 'percent', 'solutions', null], ['GST analysis', 'percent', 'solutions', null], ['Mortgage calculator', 'calculator', 'solutions', null]],
        'Advertising solutions' => [['Slider with hyperlink', 'layout', 'advertising-products#solutions', null], ['Splash page', 'layout', 'advertising-products#solutions', null], ['SEO and SMM', 'megaphone', 'advertising-products#solutions', null]],
        'Services à la carte' => [],   // shown as four category cards by the service picker below
        'Service packages' => $packages->map(fn ($p) => [$p->name, 'box', 'services-packages/'.$p->slug, null])->all(),
    ];
    // Where "View more" leads for each tab, as on the live site.
    $viewMore = ["API's and tools" => url('solutions'), 'Advertising solutions' => url('advertising-products'), 'Services à la carte' => url('services-ala-cart'), 'Service packages' => url('services-packages')];
    $sectionGap = 'mt-6 scroll-mt-24 cv-auto';
    $tinted = 'rounded-panel bg-ink-50 p-6 sm:p-8';
    $outlined = 'rounded-panel border border-ink-200 bg-white p-6 sm:p-8';
    $place = fn ($ad) => collect([$ad->city?->name ?? $ad->state?->name, $ad->country->name])->filter()->implode(', ');
@endphp
@push('head')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'Organization', 'name' => 'MAGAS', 'url' => url('/'), 'email' => config('content.contact.email'),
         'telephone' => config('content.contact.phones.0.1'), 'sameAs' => collect(config('content.social'))->pluck(2)->values()->all()],
        ['@type' => 'WebSite', 'name' => 'MAGAS', 'url' => url('/'),
         'potentialAction' => ['@type' => 'SearchAction', 'target' => url('classifieds-general').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
<x-public-layout title="World's first online business ecosystem" description="MAGAS integrates lead generation and services delivery for businesses and professionals across India and the GCC." :robots="$wireframe ? null : 'noindex,follow'" :canonical="$wireframe ? null : url('/')">
@unless ($wireframe)<div class="mx-auto max-w-[76rem]">@endunless

    {{-- 1. Slider --}}
    <section id="slider" aria-roledescription="carousel" aria-label="Featured services"
             x-data="{ i: 0, n: {{ count($slides) }}, hover: false, userPaused: false, reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches, timer: null,
                       get running() { return ! this.userPaused && ! this.hover && ! this.reduced },
                       go(k) { this.i = (k + this.n) % this.n },
                       init() { this.userPaused = this.reduced; this.timer = setInterval(() => { if (this.running) this.go(this.i + 1) }, 6500) } }"
             @mouseenter="hover = true" @mouseleave="hover = false" @focusin="hover = true" @focusout="hover = false"
             class="relative {{ $wireframe ? '' : 'mx-auto max-w-5xl' }} overflow-hidden rounded-panel border border-ink-200 bg-paper-raised shadow-[0_24px_48px_-32px_rgb(22_29_69/0.45)]">
        <div class="sr-only" aria-live="polite" aria-atomic="true" x-text="'Slide ' + (i + 1) + ' of ' + n"></div>
        {{-- All slides share one grid cell, so the section keeps the height of the tallest slide and the page below never jumps. --}}
        <div class="grid">
        @foreach ($slides as $k => [$head, $text, $icon, $link, $image])
            <div class="col-start-1 row-start-1 transition-opacity" :class="i === {{ $k }} ? 'opacity-100 duration-200 delay-100' : 'pointer-events-none opacity-0 duration-100'" :inert="i !== {{ $k }}" :aria-hidden="i !== {{ $k }}"
                 role="group" aria-roledescription="slide" aria-label="{{ $k + 1 }} of {{ count($slides) }}">
                @if ($image)
                  <div class="flex h-full flex-col">
                    <a href="{{ url($link) }}" class="block" tabindex="-1"><img src="{{ asset($image['src']) }}" width="{{ $image['w'] }}" height="{{ $image['h'] }}" alt="{{ $image['alt'] }}" @if ($k > 0) loading="lazy" @endif decoding="async" class="block h-auto w-full {{ $wireframe ? 'max-h-[22rem] object-cover' : '' }}"></a>
                    <div class="flex flex-1 flex-wrap items-center justify-between gap-3 border-t border-ink-200 bg-paper-raised px-5 py-3 sm:px-14">
                        <p class="font-display text-display-sm text-ink-900">{{ $head }}</p>
                        <div class="flex gap-2"><x-ui.button size="sm" :href="url('contact-us?service='.urlencode($head))">Enquire now</x-ui.button><x-ui.button variant="secondary" size="sm" :href="url($link)">Know more</x-ui.button></div>
                    </div>
                  </div>
                @else
                    <div class="grid h-full items-center gap-6 hero-surface px-6 py-6 sm:px-14 sm:py-8 md:min-h-60 md:grid-cols-5">
                        <div class="md:col-span-3">
                            <h2 class="font-display text-display-lg text-ink-900 sm:text-display-xl">{{ $head }}</h2>
                            @if ($text)<p class="mt-3 max-w-prose text-lg text-ink-700">{{ $text }}</p>@endif
                            <div class="mt-5 flex flex-wrap gap-3">
                                <x-ui.button :href="url('contact-us?service='.urlencode($head))">Enquire now</x-ui.button>
                                <x-ui.button variant="secondary" :href="url($link)">Know more</x-ui.button>
                            </div>
                        </div>
                        <x-ui.corridor-hero :icon="$icon" class="hidden md:col-span-2 md:flex" />
                    </div>
                @endif
            </div>
        @endforeach
        </div>

        <button type="button" class="btn absolute start-3 top-1/2 hidden -translate-y-1/2 rounded-full border border-ink-200 bg-paper-raised/90 !px-2.5 !py-2.5 shadow-md backdrop-blur hover:bg-ink-900 hover:text-white sm:inline-flex" @click="go(i - 1)" aria-label="Previous slide"><x-ui.icon name="chevron-left" /></button>
        <button type="button" class="btn absolute end-3 top-1/2 hidden -translate-y-1/2 rounded-full border border-ink-200 bg-paper-raised/90 !px-2.5 !py-2.5 shadow-md backdrop-blur hover:bg-ink-900 hover:text-white sm:inline-flex" @click="go(i + 1)" aria-label="Next slide"><x-ui.icon name="chevron-right" /></button>

        <div class="flex items-center justify-center gap-3 pb-4">
            <button type="button" @click="userPaused = ! userPaused" :aria-label="running ? 'Pause slideshow' : 'Play slideshow'" class="flex size-7 items-center justify-center rounded-full border border-ink-300 text-ink-700 hover:bg-white">
                <svg x-show="running" class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><rect x="2" y="1.5" width="3" height="9" rx="1"/><rect x="7" y="1.5" width="3" height="9" rx="1"/></svg>
                <svg x-show="! running" x-cloak class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M3 1.5v9l7.5-4.5z"/></svg>
            </button>
            <div class="flex gap-2">
                @foreach ($slides as $k => $_)
                    <button type="button" @click="go({{ $k }})" :aria-current="i === {{ $k }}" aria-label="Go to slide {{ $k + 1 }}" class="h-2 rounded-full transition-[width,background-color] duration-300 ease-out-strong" :class="i === {{ $k }} ? 'w-6 bg-brand-500' : 'w-2 bg-ink-300 hover:bg-ink-400'"></button>
                @endforeach
            </div>
        </div>
        {{-- Time left on this slide: only moves while the slideshow is actually running --}}
        <div class="absolute inset-x-0 bottom-0 h-0.5 bg-transparent" aria-hidden="true">
            {{-- x-for with a one-item list: a new element per slide, so the animation restarts --}}
            <template x-for="slide in [i]" :key="slide"><div class="slide-progress h-full origin-left bg-brand-500" :class="running ? 'is-running' : 'is-paused'"></div></template>
        </div>
    </section>

    {{-- 2. About strip with provider search --}}
    <section id="about-us" class="mt-6 grid items-center gap-6 rounded-panel bg-ink-100 p-5 sm:p-6 lg:grid-cols-2 lg:p-8" data-reveal>
        <div>
            <h1 class="text-display-lg tracking-[-0.03em] sm:text-[2.5rem] sm:leading-[1.08]">World's first online business ecosystem</h1>
            <p class="mt-3 max-w-prose text-ink-700">A service media pioneer, MAGAS integrates lead generation and services delivery at your desktop to build momentum for your transactional business and your professional leadership. <a href="{{ url('about-us') }}" class="font-semibold text-brand-700 underline">Read more</a></p>
        </div>
        <form action="{{ url('pro-standard') }}" method="get" role="search" aria-label="Find a service provider" class="search-card grid content-center gap-3 sm:grid-cols-2"
              x-data="{ states: [], async load(e) { this.states = e.target.value ? await (await fetch('{{ url('locations') }}/' + e.target.value + '/states')).json() : [] } }">
            <label class="sr-only" for="h-type">Service type</label>
            <select id="h-type" name="category" class="field"><option value="">Select service type</option>@foreach ($categories as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</select>
            <label class="sr-only" for="h-ind">Industry</label>
            <select id="h-ind" name="industry" class="field"><option value="">Select industry</option>@foreach ($industries as $i)<option value="{{ $i->slug }}">{{ $i->name }}</option>@endforeach</select>
            <label class="sr-only" for="h-country">Service country</label>
            <select id="h-country" name="country" class="field" @change="load($event)"><option value="">Service country</option>@foreach ($countries as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</select>
            <label class="sr-only" for="h-state">Service location</label>
            <select id="h-state" name="state" class="field"><option value="">Service location</option><template x-for="s in states" :key="s.slug"><option :value="s.slug" x-text="s.name"></option></template></select>
            <x-ui.button type="submit" class="sm:col-span-2 sm:justify-self-end">Find service provider <x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
        </form>
    </section>

    {{-- 3. Pick a product to advertise: one row of compact tiles --}}
    @php
        $tiles = [
            ['SMEs', 'store', 'landing/sme', null], ["PRO's", 'user', 'landing/premium', 'Free'], ['Opportunities', 'target', 'landing/opportunity', null],
            ['Classifieds', 'clipboard', 'landing/classifieds', 'Free'], ['Whitepapers', 'file', 'landing/whitepaper', null], ['Blogs', 'pen', 'landing/blog', 'Free'],
            ['Service packages', 'box', 'services-packages', null], ['Elite Network', 'award', 'magas-network#apply', null],
        ];
        // What each tile says when hovered, as on the live site: [product for the price, description, extra line]
        $tips = [
            'SMEs' => ['SMEs', 'For Business Owners, Enterprises, SME to Showcase their Products and Services'],
            "PRO's" => ['PRO Standard', 'Suitable for all Professionals, Proprietors, Job Seekers, Freelancers & Interns.', 'PRO Premium $99 p.y.'],
            'Opportunities' => ['Opportunities', 'For Business Owners, Enterprises, Franchisors to Branch Out, Sell off, Raise Capital, etc.'],
            'Classifieds' => ['Classifieds', 'Advertise your urgent business needs within MAGAS Community.'],
            'Whitepapers' => ['Whitepapers and PR', 'For professionals, innovators, and PRs to publish content and reach audiences.'],
            'Blogs' => ['Blogs', 'Suitable for Business and Professional Blogs to promote your Products or Services'],
            'Service packages' => ['Service packages', 'Perfect for service providers: full-page listing, free edits, media posts.'],
            'Elite Network' => [null, 'For professionals and businesses who join the Elite Network as an Associate or Channel Partner.', 'Subject to MAGAS evaluation and onboarding.'],
        ];
    @endphp
    <section id="advertising" class="mt-6 scroll-mt-24 {{ $tinted }}">
        <x-ui.section-header title="Pick a product to advertise" />
        <ul data-reveal class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
            @foreach ($tiles as [$label, $icon, $path, $badge])
                @php
                    $tip = $tips[$label];
                    $product = $tip[0] ? collect($content['products'])->firstWhere('name', $tip[0]) : null;
                @endphp
                <li class="group relative flip-scene">
                    <div class="flip-card relative h-full min-h-[12.5rem]">
                        <a href="{{ url($path) }}" aria-describedby="tile-tip-{{ $loop->index }}" class="tile panel panel-lift flip-face absolute inset-0 flex flex-col items-center justify-center gap-3 p-4 text-center lg:p-3">
                            <span class="tile-icon flex size-12 items-center justify-center rounded-panel bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" class="size-6" /></span>
                            <span class="flex items-center gap-1 text-sm font-semibold text-ink-900">{{ $label }}<x-ui.icon name="arrow-right" class="tile-arrow size-3.5 text-brand-600" /></span>
                            @if ($badge)<x-ui.badge tone="verified" class="-mt-1.5">{{ $badge }}</x-ui.badge>@endif
                        </a>
                        {{-- Back of the card: the flip shows what the product is for, as on the live site --}}
                        <a id="tile-tip-{{ $loop->index }}" href="{{ url($path) }}" tabindex="-1" aria-label="{{ $label }}: learn more" class="flip-face flip-back pointer-events-none invisible absolute inset-0 flex flex-col items-center justify-center gap-1.5 overflow-hidden rounded-panel border border-brand-500 bg-gradient-to-br from-brand-50 to-white p-3 text-center no-underline shadow-stamp transition-[visibility] delay-300 group-focus-within:pointer-events-auto group-focus-within:visible group-focus-within:delay-0 group-hover:pointer-events-auto group-hover:visible group-hover:delay-0">
                            <p class="font-display text-sm font-semibold leading-tight text-ink-900">{{ $tip[0] ?? $label }}</p>
                            <p class="text-[0.7rem] leading-snug text-ink-700">{{ $tip[1] }}</p>
                            @if (! empty($tip[2]))<p class="text-[0.65rem] font-semibold leading-tight text-pending">{{ $tip[2] }}</p>@endif
                            @if ($product)
                                <p class="mt-0.5 flex flex-wrap items-center justify-center gap-1">
                                    @if ($product['price'] === 'Free')<x-ui.badge tone="verified">Free</x-ui.badge>@else<span class="inline-flex rounded-full bg-ink-900 px-2 py-0.5 text-[0.7rem] font-semibold text-white">{{ $product['price'] }}</span>@endif
                                    @if ($product['note'])<span class="text-[0.65rem] text-ink-600">{{ $product['note'] }}</span>@endif
                                </p>
                            @endif
                            <p class="mt-1 text-[0.7rem] font-semibold text-brand-700">Learn more &rarr;</p>
                        </a>
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- Featured products: MAGAS promotes its own products here for quick purchase. Change which ones in config/magas.php ('featured_product'). --}}
        @php
            $featured = collect((array) config('magas.featured_product', 'SMEs'))->map(fn ($name) => collect($tiles)->firstWhere(0, $name))->filter()->values();
            $paired = $featured->count() > 1;
        @endphp
        @if ($featured->isNotEmpty())
            <div class="mt-5 grid gap-4 {{ $paired ? 'lg:grid-cols-2' : '' }}">
                @foreach ($featured as [$label, $icon, $path])
                    @php
                        $tip = $tips[$label];
                        $product = $tip[0] ? collect($content['products'])->firstWhere('name', $tip[0]) : null;
                    @endphp
                    <a href="{{ url($path) }}" data-featured-product class="group flex flex-col gap-4 rounded-panel bg-gradient-to-r from-ink-900 to-brand-700 p-5 text-white no-underline shadow-stamp-brand transition-transform duration-200 ease-out-strong hover:-translate-y-0.5 sm:px-6 {{ $paired ? 'justify-between' : 'sm:flex-row sm:items-center sm:justify-between' }}">
                        <span class="flex items-center gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-panel bg-white/15 text-white"><x-ui.icon :name="$icon" class="size-6" /></span>
                            <span class="block">
                                <span class="block text-xs font-semibold uppercase tracking-wider text-brand-100">Featured product</span>
                                <span class="mt-0.5 block font-display text-display-sm text-white">{{ $label }}</span>
                                <span class="mt-0.5 block max-w-prose text-sm leading-6 text-ink-100">{{ $tip[1] }}</span>
                            </span>
                        </span>
                        <span class="flex shrink-0 flex-wrap items-center justify-between gap-3">
                            <span class="flex flex-wrap items-center gap-2">
                                @if ($product)<span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">{{ $product['price'] }}@if ($product['note']) <span class="ms-1 font-normal text-ink-200">{{ $product['note'] }}</span>@endif</span>@endif
                                @if (! empty($tip[2]))<span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">{{ $tip[2] }}</span>@endif
                            </span>
                            <span class="btn btn-primary">Advertise now <x-ui.icon name="arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" /></span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 4. Procure premium services --}}
    <section id="professionalServices" data-reveal class="{{ $sectionGap }} {{ $outlined }}" x-data="{ tab: @js(array_key_first($services)) }">
        <x-ui.section-header title="Procure premium services" />
        <div class="mt-5 flex flex-wrap justify-center gap-2" role="tablist" aria-label="Premium services">
            @foreach (array_keys($services) as $name)
                <button type="button" role="tab" @click="tab = @js($name)" :aria-selected="tab === @js($name)" class="tab">{{ $name }}@if ($loop->first)<span class="ms-1.5 rounded-full bg-brand-500 px-1.5 text-[10px] font-semibold leading-4 text-white">New</span>@endif</button>
            @endforeach
        </div>
        @foreach ($services as $name => $items)
            @if ($name === 'Services à la carte')
                <div x-show="tab === @js($name)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel">
                    <x-ui.service-picker mode="cards" :groups="$content['a_la_carte']" />
                </div>
            @else
                <ul x-show="tab === @js($name)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel" class="mt-6 flex flex-wrap justify-center gap-x-8 gap-y-5">
                    @forelse ($items as [$label, $icon, $path, $badge])
                        <li><a href="{{ url($path) }}" class="group flex w-28 flex-col items-center gap-2 text-center">
                            <span class="relative flex size-[72px] items-center justify-center rounded-[18px] bg-ink-900 text-white transition-[transform,box-shadow,background-color] duration-200 ease-out-strong group-hover:-translate-y-1 group-hover:bg-brand-500 group-hover:shadow-[0_14px_24px_-12px_rgb(70_90_205/0.7)] group-active:scale-95"><x-ui.icon :name="$icon" class="size-8" />@if ($badge)<span class="absolute end-1 top-1 rounded-full bg-brand-500 px-1.5 text-[10px] font-semibold leading-4 text-white">{{ $badge }}</span>@endif</span>
                            <span class="text-sm font-medium text-ink-800 transition-colors group-hover:text-brand-700">{{ $label }}</span>
                        </a></li>
                    @empty
                        <li class="text-sm text-ink-500">Nothing here yet.</li>
                    @endforelse
                </ul>
            @endif
        @endforeach
        {{-- A plain link, not the button component: Blade does not compile @js inside a component's attributes. --}}
        <p class="mt-6 text-center"><a href="{{ url('solutions') }}" x-bind:href="@js($viewMore)[tab]" class="btn btn-secondary btn-sm">View more</a></p>
    </section>

    @if ($activity->isNotEmpty())
        <section id="activity" data-reveal class="{{ $sectionGap }} {{ $outlined }}">
            <x-ui.section-header title="Latest activity" />
            <ul class="flex snap-x gap-4 relative overflow-x-auto pb-2 [scrollbar-width:thin]" tabindex="0" aria-label="Latest images, videos and articles">
                @foreach ($activity as $post)
                    @php $article = $post->type === 'article'; @endphp
                    <li class="{{ $post->isVertical() ? 'w-52' : 'w-64' }} shrink-0 snap-start">
                        <a href="{{ $post->ad->url() }}#updates" @unless ($article) @click="if (! $event.metaKey && ! $event.ctrlKey && ! $event.shiftKey) { $event.preventDefault(); $dispatch('open-reel', @js(route('reels.show', $post))) }" x-data @endunless class="flex h-full flex-col overflow-hidden rounded-panel border border-ink-200 bg-paper-raised transition-[transform,box-shadow] duration-200 ease-out-strong hover:-translate-y-1 hover:shadow-stamp active:scale-[0.99]">
                            <span class="relative flex {{ $post->isVertical() ? 'aspect-[9/16]' : 'aspect-video' }} items-center justify-center bg-ink-900 text-white">
                                @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">@endif
                                @if ($article)<x-ui.icon name="file" class="relative size-9 text-white/70" />@endif
                                @if ($post->hasVideo())<span class="relative flex size-11 items-center justify-center rounded-full bg-black/60"><x-ui.icon name="play" class="size-5" /><span class="sr-only">Video</span></span>@endif
                            </span>
                            <span class="flex flex-1 flex-col p-3">
                                <span class="text-[0.65rem] font-semibold uppercase tracking-wider text-ink-500">{{ $post->typeLabel() }}</span>
                                <span class="truncate font-display text-sm font-semibold text-brand-700">{{ $post->ad->title }}</span>
                                <span class="mt-1 line-clamp-2 break-words text-sm text-ink-700">{{ $post->headline() }}</span>
                                <span class="mt-auto pt-2 text-xs text-ink-500">{{ $post->published_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
        <x-ui.reel-viewer />
    @endif

    {{-- 5. Latest in SMEs (dark band, carousel with arrows beside the cards) --}}
    <section id="latest" class="{{ $sectionGap }} band-dark rounded-panel p-6 text-white sm:p-8" data-reveal
             x-data="{ atStart: true, atEnd: false, sync() { const r = this.$refs.row; this.atStart = r.scrollLeft <= 4; this.atEnd = r.scrollLeft + r.clientWidth >= r.scrollWidth - 4 }, init() { this.$nextTick(() => this.sync()) } }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-display-md text-white">Latest in <span class="rounded-control bg-brand-500 px-2 py-0.5 text-base">SMEs</span></h2>
            <x-ui.button size="sm" :href="route('dashboard.ads.create', ['type' => 'sme'])">List in SMEs</x-ui.button>
        </div>
        <div class="relative mt-5">
            <button type="button" class="nav-arrow absolute start-0 top-1/2 z-10 hidden size-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp-brand transition-transform duration-150 ease-out-strong active:scale-95 sm:flex" @click="$refs.row.scrollBy({left: -320, behavior: 'smooth'})" :disabled="atStart" aria-label="Scroll left"><x-ui.icon name="chevron-left" class="size-5" /></button>
            <button type="button" class="nav-arrow absolute end-0 top-1/2 z-10 hidden size-10 -translate-y-1/2 translate-x-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp-brand transition-transform duration-150 ease-out-strong active:scale-95 sm:flex" @click="$refs.row.scrollBy({left: 320, behavior: 'smooth'})" :disabled="atEnd" aria-label="Scroll right"><x-ui.icon name="chevron-right" class="size-5" /></button>
            <ul x-ref="row" @scroll.passive="sync()" @keydown.arrow-right.prevent="$refs.row.scrollBy({left: 320, behavior: 'smooth'})" @keydown.arrow-left.prevent="$refs.row.scrollBy({left: -320, behavior: 'smooth'})" class="scroller flex snap-x gap-4 relative overflow-x-auto pb-2 [scrollbar-width:thin]" :class="{ 'has-left': ! atStart, 'at-end': atEnd }" tabindex="0" aria-label="Latest SME listings">
                @forelse ($smes as $ad)
                    <li class="w-64 shrink-0 snap-start"><a href="{{ $ad->url() }}" class="group flex h-full flex-col rounded-panel bg-paper-raised p-4 text-ink-800 transition-[transform,box-shadow] duration-200 ease-out-strong hover:-translate-y-1 hover:shadow-[0_18px_30px_-16px_rgb(0_0_0/0.6)] active:scale-[0.99]">
                        <x-ui.ad-photo :ad="$ad" class="h-20 w-full text-2xl !rounded-control" />
                        <h3 class="mt-3 font-display text-display-sm text-brand-700">{{ $ad->title }}</h3>
                        <p class="mt-1 text-xs text-ink-600">Industry: {{ $ad->industry?->name ?? 'General' }}</p>
                        <p class="text-xs text-ink-600">Service type: {{ $ad->category?->name ?? 'Others' }}</p>
                        <x-ui.stars :ad="$ad" class="mt-1.5 flex" />
                        <x-ui.updated-at :at="$ad->updated_at" class="mt-1 block" />
                        <p class="meta-row"><span class="flex items-center gap-1"><x-ui.icon name="pin" class="size-3.5" />{{ $place($ad) }}</span><span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span></p>
                    </a></li>
                @empty
                    <li class="text-sm text-ink-300">No SME listings yet.</li>
                @endforelse
            </ul>
        </div>
        <p class="mt-5 text-center"><x-ui.button variant="secondary" size="sm" :href="url('sme')" class="!border-white !bg-transparent !text-white hover:!bg-white hover:!text-ink-900">View more</x-ui.button></p>
    </section>

    {{-- 6. Featured PROs: Premium row, then Standard row --}}
    <section id="featured" data-reveal class="{{ $sectionGap }} {{ $tinted }}">
        <x-ui.section-header title="Featured PRO's" />
        @foreach ([['PRO Premium', 'award', $proPremium, 'pro-premium', 'Post in Premium', null], ['PRO Standard', 'user', $proStandard, 'pro-standard', 'Post in Standard', 'Upgrade to Premium']] as [$label, $icon, $list, $path, $post, $upgrade])
            <div class="mt-8">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-3">
                    <h3 class="flex items-center gap-2 font-display text-display-sm"><x-ui.icon :name="$icon" class="size-5 text-brand-600" />{{ $label }}</h3>
                    <div class="flex gap-2">@if ($upgrade)<x-ui.button variant="ghost" size="sm" :href="url('checkout/premium-plan')">{{ $upgrade }}</x-ui.button>@endif<x-ui.button size="sm" variant="secondary" :href="route('dashboard.ads.create')">{{ $post }}</x-ui.button></div>
                </div>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @forelse ($list as $ad)
                        <x-ui.card :href="$ad->url()" lift class="flex items-center gap-4 !p-4">
                            <x-ui.ad-photo :ad="$ad" class="size-16 text-xl !rounded-full" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-display-sm" title="{{ $ad->title }}">{{ $ad->title }}</p>
                                <p class="truncate text-sm font-medium text-brand-700">{{ $ad->category?->name ?? 'Others' }}</p>
                                <x-ui.stars :ad="$ad" class="mt-0.5 flex" />
                                <p class="mt-0.5 flex items-center justify-between text-xs text-ink-600"><span class="truncate">{{ $place($ad) }}</span><span class="ms-2 flex shrink-0 items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span></p>
                                <x-ui.updated-at :at="$ad->updated_at" class="mt-0.5 block" />
                            </div>
                        </x-ui.card>
                    @empty
                        <x-ui.empty-state title="No profiles yet" class="md:col-span-3" />
                    @endforelse
                </div>
                <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url($path)">View more</x-ui.button></p>
            </div>
        @endforeach
    </section>

    {{-- 7. Latest opportunities and classifieds --}}
    @php
        // 40000 -> "40k", 1200000 -> "1.2M"
        $compact = fn ($n) => $n >= 1000000 ? rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.').'M' : round($n / 1000).'k';
    @endphp
    <section id="classifieds" data-reveal class="{{ $sectionGap }} {{ $outlined }}">
        <x-ui.section-header title="Latest opportunities and classifieds" />

        <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-3">
            <h3 class="flex items-center gap-2 font-display text-display-sm"><x-ui.icon name="target" class="size-5 text-brand-600" />Opportunities</h3>
            <x-ui.button size="sm" variant="secondary" :href="url('opportunities')">Post in Opportunities</x-ui.button>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @forelse ($opportunities->take(3) as $o)
                <x-ui.card :href="url('opportunities/'.$o->slug)" lift class="flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <x-ui.monogram :name="$o->title" class="h-12 w-20 !rounded-control text-lg" />
                        @if ($o->investment_min && $o->investment_max)<span class="badge bg-ink-900 text-white">Invest {{ $compact($o->investment_min) }} to {{ $compact($o->investment_max) }}</span>@endif
                    </div>
                    <h4 class="mt-3 font-display text-display-sm text-brand-700">{{ \Illuminate\Support\Str::limit($o->title, 38) }}</h4>
                    <dl class="mt-2 space-y-0.5 text-xs text-ink-600">
                        <div class="flex gap-2"><dt class="w-20 shrink-0">Industry:</dt><dd class="text-ink-800">{{ $o->industry?->name ?? 'General' }}</dd></div>
                        <div class="flex gap-2"><dt class="w-20 shrink-0">Requirement:</dt><dd class="truncate text-ink-800">{{ \Illuminate\Support\Str::limit($o->summary, 28) }}</dd></div>
                    </dl>
                    <x-ui.updated-at :at="$o->updated_at" class="mt-2 block" />
                    <p class="meta-row"><span class="flex items-center gap-1"><x-ui.icon name="pin" class="size-3.5" />{{ $o->country?->name }}</span><span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($o->views) }}</span></p>
                </x-ui.card>
            @empty
                <x-ui.empty-state title="No opportunities yet" class="md:col-span-3" />
            @endforelse
        </div>
        <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url('opportunities')">View more</x-ui.button></p>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-3">
            <h3 class="flex items-center gap-2 font-display text-display-sm"><x-ui.icon name="clipboard" class="size-5 text-brand-600" />Classifieds</h3>
            <x-ui.button size="sm" variant="secondary" :href="route('dashboard.ads.create', ['type' => 'classified'])">Post in Classifieds</x-ui.button>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @forelse ($classifieds->take(3) as $ad)
                <x-ui.card :href="$ad->url()" lift class="flex flex-col">
                    <p class="flex flex-wrap items-center gap-1.5">
                        @if ($ad->is_featured)<x-ui.badge tone="brand">Featured</x-ui.badge>@endif
                        @if ($ad->category)<x-ui.badge>{{ $ad->category->name }}</x-ui.badge>@endif
                        <x-ui.updated-at :at="$ad->updated_at" />
                    </p>
                    <h4 class="mt-2 font-display text-display-sm">{{ \Illuminate\Support\Str::limit($ad->title, 42) }}</h4>
                    <p class="mt-2 line-clamp-3 text-sm text-ink-700">{{ $ad->description }}</p>
                    <p class="meta-row"><span class="flex items-center gap-1"><x-ui.icon name="pin" class="size-3.5" />{{ $place($ad) }}</span><span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span></p>
                </x-ui.card>
            @empty
                <x-ui.empty-state title="No classifieds yet" class="md:col-span-3" />
            @endforelse
        </div>
        <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url('classifieds-general')">View more</x-ui.button></p>
    </section>

    {{-- 8. Insights (dark band): whitepapers + videos --}}
    <section id="insights" class="{{ $sectionGap }} band-dark rounded-panel p-6 text-white sm:p-8" data-reveal>
        <x-ui.section-header title="Insights" :dark="true" />
        <div class="mt-8 grid gap-8 lg:grid-cols-4">
            <div class="lg:col-span-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-600 pb-3">
                    <h3 class="font-display text-display-sm text-white">Featured <span class="rounded-control bg-brand-500 px-2 py-0.5 text-sm">Whitepapers and PR</span></h3>
                    <x-ui.button size="sm" :href="url('whitepaper-and-pr')">Post in Whitepapers and PR</x-ui.button>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    @forelse ($whitepapers->take(3) as $w)
                        <a href="{{ url('blog/'.$w->slug) }}" class="flex flex-col rounded-panel bg-paper-raised p-3 text-ink-800 transition-transform duration-150 ease-out-strong active:scale-[0.99]">
                            <x-ui.monogram :name="$w->title" class="h-28 w-full !rounded-control text-3xl" />
                            <h4 class="mt-3 line-clamp-2 font-display text-display-sm text-brand-700">{{ $w->title }}</h4>
                            <p class="mt-1 flex flex-wrap gap-1.5">@if ($w->category)<x-ui.badge>{{ $w->category->name }}</x-ui.badge>@endif</p>
                            <p class="mt-2 flex items-center justify-between text-xs text-ink-700"><span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($w->views) }} views</span><span>{{ $w->city?->name }}</span></p>
                        </a>
                    @empty
                        <p class="text-sm text-ink-300 sm:col-span-3">No whitepapers yet.</p>
                    @endforelse
                </div>
                <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url('whitepaper-and-pr')" class="!border-white !bg-transparent !text-white hover:!bg-white hover:!text-ink-900">View more</x-ui.button></p>
            </div>
            <div x-data="{ play: false }">
                <div class="border-b border-ink-600 pb-3"><h3 class="font-display text-display-sm"><span class="rounded-control bg-brand-500 px-2 py-0.5 text-sm">Videos</span></h3></div>
                <div class="mt-4 aspect-video overflow-hidden rounded-panel bg-ink-800">
                    <button type="button" x-show="! play" @click="play = true" class="group flex size-full flex-col items-center justify-center gap-2 text-ink-200" aria-label="Play the MAGAS video">
                        <span class="flex size-14 items-center justify-center rounded-full bg-brand-500 text-white transition-transform duration-150 ease-out-strong group-active:scale-95"><x-ui.icon name="play" class="size-6" /></span>
                        <span class="text-xs">Loads the video from Vimeo</span>
                    </button>
                    <template x-if="play"><iframe src="https://player.vimeo.com/video/1239373155?h=5d4ae262bc&dnt=1&autoplay=1" title="MAGAS video" class="size-full" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe></template>
                </div>
                <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url('magasvideos')" class="!border-white !bg-transparent !text-white hover:!bg-white hover:!text-ink-900">View more</x-ui.button></p>
            </div>
        </div>
    </section>

    {{-- 9. Recent blogs --}}
    <section id="blog" data-reveal class="{{ $sectionGap }} {{ $tinted }}">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-3">
            <h2 class="font-display text-display-md">Recent <span class="rounded-control bg-brand-500 px-2 py-0.5 text-base text-white">Blogs</span></h2>
            <x-ui.button size="sm" variant="secondary" :href="url('blog')">Post in Blogs</x-ui.button>
        </div>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach ($blogs as $p)
                <x-ui.card :href="url('blog/'.$p->slug)" lift class="flex gap-4 !p-3">
                    <x-ui.monogram :name="$p->title" class="hidden size-24 !rounded-control text-2xl sm:inline-flex" />
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-1.5 text-xs text-ink-500">
                            <span>{{ $p->published_at?->format('j M Y') }}</span>
                            <x-ui.badge>{{ max(1, (int) ceil(str_word_count(strip_tags((string) $p->body)) / 200)) }} min read</x-ui.badge>
                        </p>
                        <h3 class="mt-1 line-clamp-2 font-display text-display-sm">{{ $p->title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-ink-700">{{ $p->excerpt }}</p>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <p class="mt-4 text-center"><x-ui.button variant="secondary" size="sm" :href="url('blog')">View more</x-ui.button></p>
    </section>

    {{-- Version B: enquiry, sectors, join and newsletter float as icons on the left (wide screens); below that they are ordinary panels here. --}}
    @if ($wireframe)

    {{-- Floating icons on the left edge. Each opens its panel beside it. Below the wide breakpoint they are ordinary panels. --}}
    <aside aria-label="Enquiry and sectors" class="mt-6 space-y-4 xl:fixed xl:start-3 xl:top-1/2 xl:z-40 xl:mt-0 xl:-translate-y-1/2 xl:space-y-2.5">
        <x-ui.dock-panel id="rail-enquiry" title="Send your enquiry" icon="mail" :open-on-load="session('status') || $errors->any()">
            <p class="mt-1 text-sm text-ink-600">Tell us what you need and the team will get back to you.</p>
            <div class="mt-4 pb-1"><x-flash /><x-lead-form :action="url('contact-us')" button="Send enquiry" /></div>
        </x-ui.dock-panel>
        <x-ui.dock-panel id="rail-sectors" title="Sectors we specialise" icon="briefcase" tone="tinted">
            @if ($industries->isNotEmpty())
            <ul class="mt-3 space-y-1">
                @foreach ($industries->take(8) as $industry)
                    <li><a href="{{ url('classifieds-general') }}?industry={{ $industry->slug }}" class="block rounded-control px-2 py-1.5 text-sm text-ink-800 no-underline hover:bg-ink-100 xl:hover:bg-ink-50">{{ $industry->name }}</a></li>
                @endforeach
            </ul>
            @endif
            <p class="mt-3 pb-1"><a href="{{ url('classifieds-general') }}" class="text-sm font-semibold text-brand-700 underline">Browse all sectors</a></p>
        </x-ui.dock-panel>
        <x-ui.dock-panel id="rail-join" title="Join our community" icon="users">
            <p class="mt-1 text-sm text-ink-600">A free account lets you post listings and answer enquiries.</p>
            <div class="mt-4 pb-1">
                @guest
                    <x-ui.button class="w-full" :href="route('register')">Sign up free</x-ui.button>
                @else
                    <x-ui.button class="w-full" :href="url('dashboard')">Go to your dashboard</x-ui.button>
                @endguest
            </div>
        </x-ui.dock-panel>
            <x-ui.dock-panel id="rail-newsletter" title="Keep updated with our newsletter" icon="inbox" tone="tinted" :open-on-load="session('newsletter') || $errors->newsletter->any()">
            <form method="post" action="{{ url('newsletter') }}" class="mt-3 pb-1">
                @csrf
                <label for="nl-email" class="sr-only">Email address</label>
                <div class="flex flex-col gap-2"><input id="nl-email" name="email" type="email" required placeholder="Email" class="field"><x-ui.button type="submit" class="w-full"><x-ui.icon name="send" class="size-4" />Subscribe</x-ui.button></div>
                @if (session('newsletter'))<p class="mt-2 text-sm font-medium text-verified" role="status">{{ session('newsletter') }}</p>@endif
                @error('email', 'newsletter')<p class="field-message">{{ $message }}</p>@enderror
            </form>
        </x-ui.dock-panel>
    </aside>

    @endif

    {{-- 10. Elite Network: the same directory as the Network page --}}
    <section id="network" data-reveal class="{{ $sectionGap }} {{ $outlined }} text-center">
        <h2 class="text-display-md">MAGAS Elite Network</h2>
        @php($logos = $clients->concat($partners)->take(12))
        @if ($logos->isNotEmpty())
            {{-- Logos only, in a scrolling row like the live site: every logo sits centred in the same box, slightly toned down until hovered. --}}
            <div class="relative mx-auto mt-6 max-w-5xl px-6"
                 x-data="{ atStart: true, atEnd: false, sync() { const r = this.$refs.row; this.atStart = r.scrollLeft <= 4; this.atEnd = r.scrollLeft + r.clientWidth >= r.scrollWidth - 4 }, init() { this.$nextTick(() => this.sync()) } }" @resize.window.debounce.150ms="sync()">
                <button type="button" class="nav-arrow absolute start-0 top-1/2 z-10 hidden size-9 -translate-y-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp transition-transform duration-150 ease-out-strong active:scale-95 sm:flex" x-show="! (atStart && atEnd)" @click="$refs.row.scrollBy({left: -260, behavior: 'smooth'})" :disabled="atStart" aria-label="Scroll left"><x-ui.icon name="chevron-left" class="size-5" /></button>
                <button type="button" class="nav-arrow absolute end-0 top-1/2 z-10 hidden size-9 -translate-y-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp transition-transform duration-150 ease-out-strong active:scale-95 sm:flex" x-show="! (atStart && atEnd)" @click="$refs.row.scrollBy({left: 260, behavior: 'smooth'})" :disabled="atEnd" aria-label="Scroll right"><x-ui.icon name="chevron-right" class="size-5" /></button>
                <ul x-ref="row" @scroll.passive="sync()" class="scroller flex snap-x items-center gap-5 relative overflow-x-auto [scrollbar-width:none]" :class="{ 'justify-center': atStart && atEnd }" aria-label="Elite Network members" tabindex="0">
                    @foreach ($logos as $m)
                        <li class="flex h-[6.25rem] w-[7.5rem] shrink-0 snap-start items-center justify-center">
                            @if ($m->logoUrl())<img src="{{ $m->logoUrl() }}" alt="{{ $m->name }}" loading="lazy" decoding="async" class="netimg max-h-full max-w-full object-contain grayscale-[0.9] transition duration-200 ease-out-strong hover:grayscale-0">
                            @else<x-ui.monogram :name="$m->name" class="size-20 text-xl !rounded-full" />@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="mt-6 flex justify-center">
            <x-ui.button :href="url('magas-network#apply')">Join the Elite Membership</x-ui.button>
        </div>
    </section>

    @unless ($wireframe)
    {{-- 11. Newsletter --}}
    <section id="newsletter" data-reveal class="{{ $sectionGap }} hero-surface flex flex-col items-center gap-4 rounded-panel border border-ink-200 p-6 md:flex-row md:justify-between">
        <div class="flex items-center gap-3"><span class="flex size-11 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-ui.icon name="mail" /></span><h2 class="font-display text-display-sm">Keep updated with our newsletter</h2></div>
        <form method="post" action="{{ url('newsletter') }}" class="w-full md:max-w-md">
            @csrf
            <label for="nl-email" class="sr-only">Email address</label>
            <div class="flex gap-2"><input id="nl-email" name="email" type="email" required placeholder="Email" class="field"><x-ui.button type="submit"><x-ui.icon name="send" class="size-4" />Subscribe</x-ui.button></div>
            @if (session('newsletter'))<p class="mt-2 text-sm font-medium text-verified" role="status">{{ session('newsletter') }}</p>@endif
            @error('email', 'newsletter')<p class="field-message">{{ $message }}</p>@enderror
        </form>
    </section>
    @endunless

    @unless ($wireframe)</div>@endunless

    {{-- Review aid: flip between the two home page layouts. Remove once the client has decided. --}}
    <nav aria-label="Compare home page layouts" class="fixed bottom-20 end-4 z-40 hidden items-center gap-1 rounded-full border border-ink-200 bg-white/90 p-1 text-xs shadow-stamp backdrop-blur-xl md:flex">
        <span class="px-2 font-semibold text-ink-500">Layout</span>
        <a href="{{ route('home.classic') }}" @if (! $wireframe) aria-current="page" @endif class="rounded-full px-3 py-1.5 font-semibold no-underline {{ $wireframe ? 'text-ink-800 hover:bg-ink-100' : 'bg-brand-500 text-white' }}">A &middot; Single column</a>
        <a href="{{ route('home') }}" @if ($wireframe) aria-current="page" @endif class="rounded-full px-3 py-1.5 font-semibold no-underline {{ $wireframe ? 'bg-brand-500 text-white' : 'text-ink-800 hover:bg-ink-100' }}">B &middot; Wireframe</a>
    </nav>

    {{-- Floating section menu: jumps to each home section and highlights the one in view. --}}
    @php($jumps = ['advertising' => 'Products', 'professionalServices' => 'Services', 'latest' => "SME's", 'featured' => "PRO's", 'classifieds' => 'Opportunities', 'insights' => 'Insights', 'blog' => 'Blogs', 'network' => 'Elite Network'])
    <x-ui.jump-menu :items="$jumps" />
</x-public-layout>
