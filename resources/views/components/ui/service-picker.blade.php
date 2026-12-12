@props(['groups' => [], 'catalogue' => [], 'details' => [], 'mode' => 'tabs', 'active' => null])
@php
    $source = $mode === 'tabs' ? $catalogue : $groups;
    $names = array_keys($source);
    $active = $active ?? $names[0];
    $slugOf = fn ($item) => \Illuminate\Support\Str::slug($item);
    $page = fn ($item) => in_array($slugOf($item), config('magas.services'), true) ? url($slugOf($item)) : ($slugOf($item) === 'solutions' ? url('solutions') : null);
    $icons = ['Advisory' => 'briefcase', 'Corporate services' => 'store', 'Capital' => 'card', 'Technology' => 'cpu'];
    // A service that has its own page on the site links to it; the rest go straight to the inquiry form.
    $landing = collect($groups)->map(fn ($items) => collect($items)->mapWithKeys(fn ($item) => [$item => $page($item)])->all())->all();
    // Every service the page can show, keyed by name, plus the first service of each category (picked when its tab opens).
    $entries = [];
    $firsts = [];
    foreach ($catalogue as $category => $subgroups) {
        foreach ($subgroups as $heading => $items) {
            foreach ($items as $item) {
                $entries[$item] = ['name' => $item, 'group' => $heading, 'category' => $category, 'url' => $page($item), 'intro' => $details[$item]['intro'] ?? null, 'includes' => $details[$item]['includes'] ?? []];
                $firsts[$category] ??= $item;
            }
        }
    }
    $chip = 'rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors duration-150';
@endphp
{{-- Pick a service and an "Inquire now" button appears; it opens the Business inquiry form on this same page. --}}
<div x-data="{ tab: @js($active), q: '', selected: @js($mode === 'tabs' ? ($entries[$firsts[$active] ?? ''] ?? null) : null), entries: @js($entries), firsts: @js($firsts), order: @js($names), detailVisible: true,
     match(name) { return ! this.q || name.toLowerCase().includes(this.q.trim().toLowerCase()); },
     get matches() { return Object.keys(this.entries).filter(n => this.match(n)).length; },
     init() {
         if (@js($mode !== 'tabs')) { return; }
         const want = new URLSearchParams(location.search).get('service');
         if (want && this.entries[want]) { this.selected = this.entries[want]; this.tab = this.selected.category; }
         const panel = document.getElementById('service-detail');
         if ('IntersectionObserver' in window && panel) { new IntersectionObserver(([e]) => { this.detailVisible = e.isIntersecting; }).observe(panel); }
         this.$watch('selected', () => {
             if (matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
             document.querySelectorAll('#service-detail [data-swap]').forEach(el => el.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 180, easing: 'cubic-bezier(0.23, 1, 0.32, 1)' }));
         });
     },
     remember() {
         const url = new URL(location.href);
         url.searchParams.set('type', this.order.indexOf(this.selected.category) + 1);
         url.searchParams.set('service', this.selected.name);
         history.replaceState(null, '', url);
     },
     pick(name, scroll = false) {
         this.selected = this.entries[name];
         this.remember();
         if (scroll && window.innerWidth < 1024) { this.$nextTick(() => document.getElementById('service-detail').scrollIntoView({ behavior: 'smooth', block: 'nearest' })); }
     },
     openCategory(name) {
         this.q = ''; this.tab = name; this.pick(this.firsts[name]);
         this.$nextTick(() => { const step = document.getElementById('step-2'); if (step.getBoundingClientRect().top > innerHeight * 0.6) { step.scrollIntoView({ behavior: 'smooth', block: 'start' }); } });
     },
     moveTab(step) {
         const next = (this.order.indexOf(this.tab) + step + this.order.length) % this.order.length;
         this.q = ''; this.tab = this.order[next]; this.pick(this.firsts[this.tab]);
         this.$nextTick(() => document.getElementById('category-tab-' + next).focus());
     },
     pickFirstMatch() {
         const first = Object.keys(this.entries).find(n => this.match(n));
         if (first) { this.pick(first, true); }
     } }" @keydown.window="if ($event.key === '/' && ! $event.metaKey && ! $event.ctrlKey && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $refs.search && $refs.search.focus(); }">
    @if ($mode === 'tabs')
        {{-- Category cards: they work as tabs, and a search box narrows every service at once --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Step 1</p>
                <h2 class="font-display text-display-md text-ink-900">Choose a category</h2>
            </div>
            <label class="relative block sm:w-80">
                <span class="sr-only">Search all services</span>
                <x-ui.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-500" />
                <input type="search" x-ref="search" x-model="q" @keydown.enter.prevent="pickFirstMatch()" @keydown.escape="q = ''" placeholder="Search all {{ count($entries) }} services" class="field !ps-10 !pe-16 [&::-webkit-search-cancel-button]:hidden" autocomplete="off" enterkeyhint="search">
                <button type="button" x-show="q" x-cloak @click="q = ''; $refs.search.focus()" class="absolute end-2 top-1/2 flex size-7 -translate-y-1/2 items-center justify-center rounded-full text-ink-600 transition-colors duration-150 hover:bg-ink-100 hover:text-ink-900 active:scale-95 motion-reduce:transition-none" aria-label="Clear search"><x-ui.icon name="close" class="size-4" /></button>
                <kbd x-show="! q" class="pointer-events-none absolute end-3 top-1/2 hidden -translate-y-1/2 rounded border border-ink-200 bg-paper px-1.5 py-0.5 font-sans text-xs text-ink-600 sm:block" aria-hidden="true">/</kbd>
                <span class="sr-only" role="status" aria-live="polite" x-text="q ? matches + (matches === 1 ? ' service found' : ' services found') : ''"></span>
            </label>
        </div>
        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" role="tablist" aria-label="Service categories" @keydown.arrow-right.prevent="moveTab(1)" @keydown.arrow-left.prevent="moveTab(-1)">
            @foreach ($names as $g)
                @php
                    $count = collect($catalogue[$g])->flatten()->count();
                    $sample = collect($catalogue[$g])->flatten()->take(3)->implode(', ');
                @endphp
                <button type="button" role="tab" id="category-tab-{{ $loop->index }}" @click="openCategory(@js($g))" :aria-selected="tab === @js($g) && ! q" :tabindex="tab === @js($g) ? 0 : -1"
                        :class="tab === @js($g) && ! q ? 'border-brand-500 bg-ink-900 text-white shadow-stamp-brand' : 'border-ink-200 bg-white text-ink-900 hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-stamp'"
                        class="group flex flex-col gap-3 rounded-panel border p-4 text-start transition-[transform,box-shadow,border-color,background-color] duration-200 ease-out-strong active:scale-[0.98] motion-reduce:transition-none">
                    <span class="flex items-center justify-between">
                        <span :class="tab === @js($g) && ! q ? 'bg-white/15 text-white' : 'bg-brand-50 text-brand-600'" class="flex size-10 items-center justify-center rounded-panel transition-colors duration-200"><x-ui.icon :name="$icons[$g] ?? 'briefcase'" class="size-5" /></span>
                        <span :class="tab === @js($g) && ! q ? 'bg-white/15 text-white' : 'bg-ink-100 text-ink-700'" class="rounded-full px-2.5 py-0.5 text-xs font-semibold" aria-label="{{ $count }} services">{{ $count }} services</span>
                    </span>
                    <span class="font-display text-display-sm">{{ $g }}</span>
                    <span :class="tab === @js($g) && ! q ? 'text-ink-300' : 'text-ink-600'" class="line-clamp-2 text-xs leading-5">{{ $sample }} and more</span>
                </button>
            @endforeach
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start">
            <div id="step-2" class="scroll-mt-24">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Step 2</p>
                <h2 class="mb-4 font-display text-display-md text-ink-900"><span x-show="! q">Pick a service</span><span x-show="q" x-cloak>Results for &ldquo;<span x-text="q"></span>&rdquo; <span class="ms-1 text-base font-normal text-ink-600" x-text="'(' + matches + ')'"></span></span></h2>
                <div x-show="q && matches === 0" x-cloak class="panel p-8 text-center">
                    <p class="font-display text-display-sm text-ink-900">No service matches that.</p>
                    <p class="mt-1 text-sm text-ink-600">Tell us what you need and we will find a provider.</p>
                    <button type="button" class="btn btn-primary mt-4" @click="$dispatch('open-inquiry', { service: q })">Send a custom inquiry</button>
                </div>
                @foreach ($catalogue as $g => $subgroups)
                    <div x-show="q ? true : tab === @js($g)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel" class="grid gap-4 {{ count($subgroups) > 1 ? 'md:grid-cols-2' : '' }}">
                        @foreach ($subgroups as $heading => $items)
                            <section x-show="! q || @js($items).some(n => match(n))" class="panel overflow-hidden text-start">
                                <header class="flex items-center justify-between gap-2 border-b border-ink-100 bg-paper px-5 py-3">
                                    <h3 class="font-display text-display-sm text-ink-900">{{ $heading !== '' ? $heading : $g }}<span x-show="q" class="ms-2 text-xs font-normal text-ink-500">{{ $g }}</span></h3>
                                    @if ($heading !== '' && $page($heading))<a href="{{ $page($heading) }}" class="text-xs font-semibold">Learn more</a>@endif
                                </header>
                                <ul class="p-2 {{ $heading === '' ? 'sm:columns-2 sm:gap-x-2' : '' }}">
                                    @foreach ($items as $item)
                                        <li x-show="match(@js($item))" class="break-inside-avoid"><button type="button" @click="pick(@js($item), true)" :aria-pressed="selected.name === @js($item)"
                                                :class="selected.name === @js($item) ? 'bg-brand-500 text-white shadow-stamp-brand' : 'text-ink-800 hover:bg-brand-50 hover:text-brand-700'" class="group/row flex w-full items-center justify-between gap-2 rounded-panel px-3 py-2.5 text-start text-sm font-medium transition-[background-color,color,transform] duration-150 active:scale-[0.99] motion-reduce:transition-none">{{ $item }}<x-ui.icon name="chevron-right" class="size-4 shrink-0 opacity-60 transition-transform duration-150 group-hover/row:translate-x-0.5 motion-reduce:transition-none" /></button></li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- The picked service: always visible beside the list on wide screens, with the inquiry button in it --}}
            <aside id="service-detail" aria-live="polite" class="overflow-hidden rounded-panel border border-ink-200 bg-white text-start shadow-stamp lg:sticky lg:top-24">
                <div data-swap class="bg-gradient-to-br from-ink-900 to-brand-700 p-6 text-white">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-100"><span x-text="selected.category"></span><template x-if="selected.group"><span> / <span x-text="selected.group"></span></span></template></p>
                    <h2 class="mt-1 font-display text-display-md !text-white" x-text="selected.name"></h2>
                </div>
                <div data-swap class="p-6">
                    <p class="text-sm leading-6 text-ink-700" x-text="selected.intro || 'Tell us what you need and we will connect you with a suitable provider.'"></p>
                    <div class="mt-5 grid gap-2">
                        <button type="button" class="btn btn-primary w-full justify-center" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now <x-ui.icon name="arrow-right" class="size-4" /></button>
                        <a x-show="selected.url" :href="selected.url" class="btn btn-secondary w-full justify-center">Learn more</a>
                    </div>
                    <ul x-show="selected.includes.length" class="mt-5 space-y-2 border-t border-ink-100 pt-5">
                        <template x-for="line in selected.includes" :key="line"><li class="flex items-start gap-2 text-sm text-ink-800"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span><span x-text="line"></span></li></template>
                    </ul>
                    <ol x-show="! selected.includes.length" class="mt-5 space-y-3 border-t border-ink-100 pt-5 text-sm text-ink-800">
                        <li class="flex items-start gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">1</span>Send a short inquiry about what you need.</li>
                        <li class="flex items-start gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">2</span>We match you with a suitable provider.</li>
                        <li class="flex items-start gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">3</span>Compare the quotes and choose.</li>
                    </ol>
                    <p class="mt-5 text-xs leading-5 text-ink-600">We connect you with a suitable provider. No obligation.</p>
                </div>
            </aside>
        </div>

        {{-- Phones: once the detail panel has scrolled out of view, the picked service and its Inquire button stay reachable --}}
        <div x-show="! detailVisible && selected" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-full opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition duration-150 ease-out" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="translate-y-full opacity-0"
             class="fixed inset-x-0 bottom-0 z-40 border-t border-ink-200 bg-white/95 py-3 pe-4 ps-20 shadow-stamp backdrop-blur lg:hidden">
            <div class="flex items-center justify-between gap-3">
                <p class="min-w-0 truncate text-sm font-semibold text-ink-900" x-text="selected && selected.name"></p>
                <button type="button" class="btn btn-primary btn-sm shrink-0" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now</button>
            </div>
        </div>
    @else
        {{-- Home page tab: one card per category. The first services show as chips, the rest open with "more". --}}
        @php
            $blurbs = ['Advisory' => 'Expert guidance for decisions that matter', 'Corporate services' => 'Set up, run and stay compliant', 'Capital' => 'Funding, listings and investor support', 'Technology' => 'Build and run your digital presence'];
            $visible = 8;
        @endphp
        <ul class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($groups as $g => $items)
                <li class="flex" x-data="{ all: false }">
                    <div class="flex w-full flex-col rounded-panel border border-ink-200 bg-paper-raised p-5 text-start transition-[box-shadow,border-color] duration-200 ease-out-strong hover:border-brand-300 hover:shadow-stamp">
                        <a href="{{ url('services-ala-cart?type='.$loop->iteration) }}" class="group/head flex items-start gap-3 no-underline">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition-colors duration-200 group-hover/head:bg-brand-600 group-hover/head:text-white"><x-ui.icon :name="$icons[$g] ?? 'briefcase'" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2"><span class="font-display text-display-sm text-ink-900 group-hover/head:text-brand-700">{{ $g }}</span><x-ui.icon name="arrow-right" class="size-4 shrink-0 text-ink-400 transition-[transform,color] duration-200 group-hover/head:translate-x-0.5 group-hover/head:text-brand-600" /></span>
                                <span class="mt-0.5 block text-xs leading-5 text-ink-600">{{ $blurbs[$g] ?? '' }}</span>
                            </span>
                        </a>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-ink-500">{{ count($items) }} services</p>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($items as $item)
                                <li @if ($loop->index >= $visible) x-show="all" x-cloak @endif><button type="button" @click="selected = { name: @js($item), url: @js($landing[$g][$item]) }" :aria-pressed="selected && selected.name === @js($item)"
                                        :class="selected && selected.name === @js($item) ? 'border-brand-600 bg-brand-600 text-white shadow-stamp-brand' : 'border-ink-200 bg-white text-ink-800 hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700'" class="rounded-full border px-3 py-1 text-xs font-medium transition-[background-color,border-color,color,transform] duration-150 ease-out-strong active:scale-95 motion-reduce:transition-none">{{ $item }}</button></li>
                            @endforeach
                        </ul>
                        @if (count($items) > $visible)
                            <button type="button" @click="all = ! all" :aria-expanded="all" class="mt-3 self-start text-xs font-semibold text-brand-700 hover:text-brand-800"><span x-show="! all">Show {{ count($items) - $visible }} more</span><span x-show="all" x-cloak>Show fewer</span></button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($mode !== 'tabs')
    <div x-show="selected" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="status" aria-live="polite"
         class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-panel bg-gradient-to-br from-ink-900 to-brand-700 p-4 text-start text-white shadow-stamp sm:px-6">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-100">You picked</p>
            <p class="truncate font-display text-display-sm text-white" x-text="selected && selected.name"></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a x-show="selected && selected.url" :href="selected && selected.url" class="btn btn-secondary btn-sm !border-white/40 !bg-transparent !text-white hover:!bg-white/10">Learn more</a>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now <x-ui.icon name="arrow-right" class="size-4" /></button>
        </div>
    </div>
    @endif
</div>
