@php $quotes = $content['testimonials']; $steps = $content['network']['steps']; @endphp
<x-public-layout title="MAGAS Network" description="MAGAS Network is your trusted business partners. Join the Elite Network as an Associate Partner or a Channel Partner.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Network', null]]" />

    {{-- What members say --}}
    <section aria-roledescription="carousel" aria-label="What members say" class="band-dark relative overflow-hidden rounded-panel px-6 py-10 text-white sm:px-16 sm:py-14"
             x-data="{ i: 0, n: {{ count($quotes) }}, hover: false, paused: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
                       get running() { return ! this.paused && ! this.hover },
                       go(k) { this.i = (k + this.n) % this.n },
                       init() { setInterval(() => { if (this.running) this.go(this.i + 1) }, 8000) } }"
             @mouseenter="hover = true" @mouseleave="hover = false" @focusin="hover = true" @focusout="hover = false">
        <div class="sr-only" aria-live="polite" x-text="'Testimonial ' + (i + 1) + ' of ' + n"></div>
        @foreach ($quotes as $k => [$quote, $who])
            <figure x-show="i === {{ $k }}" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" class="mx-auto max-w-3xl text-center">
                <blockquote class="font-display text-display-md text-white sm:text-display-lg">{{ $quote }}</blockquote>
                <figcaption class="mt-5 text-ink-300">{{ $who }}</figcaption>
            </figure>
        @endforeach
        <div class="mt-8 flex items-center justify-center gap-3">
            <button type="button" class="btn !px-2.5 !py-2 text-white" style="border:1px solid #5c5178" @click="go(i - 1)" aria-label="Previous testimonial"><x-ui.icon name="chevron-left" class="size-4" /></button>
            <button type="button" @click="paused = ! paused" :aria-label="running ? 'Pause testimonials' : 'Play testimonials'" class="flex size-7 items-center justify-center rounded-full border border-ink-500 text-ink-200 hover:bg-white/10">
                <svg x-show="running" class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><rect x="2" y="1.5" width="3" height="9" rx="1"/><rect x="7" y="1.5" width="3" height="9" rx="1"/></svg>
                <svg x-show="! running" x-cloak class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true"><path d="M3 1.5v9l7.5-4.5z"/></svg>
            </button>
            <div class="flex gap-2">@foreach ($quotes as $k => $_)<button type="button" @click="go({{ $k }})" :aria-current="i === {{ $k }}" aria-label="Go to testimonial {{ $k + 1 }}" class="h-2 w-2 rounded-full transition-colors duration-200" :class="i === {{ $k }} ? 'bg-brand-500' : 'bg-ink-500'"></button>@endforeach</div>
            <button type="button" class="btn !px-2.5 !py-2 text-white" style="border:1px solid #5c5178" @click="go(i + 1)" aria-label="Next testimonial"><x-ui.icon name="chevron-right" class="size-4" /></button>
        </div>
    </section>

    {{-- Intro and the two ways to join --}}
    <section class="mt-14">
        <h1 class="text-display-lg">MAGAS Network</h1>
        <p class="mt-2 max-w-prose text-lg text-ink-700">Your trusted business partners. Membership is subject to MAGAS evaluation and the onboarding process.</p>
        <div class="mt-6 grid gap-5 md:grid-cols-2">
            <x-ui.card class="flex flex-col">
                <h2 class="text-display-sm">Associate Partner</h2><p class="text-sm text-ink-500">Lead generation</p>
                <ul class="mt-4 flex-1 list-disc space-y-2 ps-5 text-sm text-ink-800"><li>Brand licence to operate as a MAGAS Associate</li><li>Earn commission on ad sales of up to 30%</li><li>Earn commission on services sales of up to 15%</li></ul>
                <x-ui.button :href="url('magas-network?role=associate#apply')" class="mt-5 self-start">Become an Associate</x-ui.button>
            </x-ui.card>
            <x-ui.card class="flex flex-col">
                <h2 class="text-display-sm">Channel Partner</h2><p class="text-sm text-ink-500">Services delivery</p>
                <ul class="mt-4 flex-1 list-disc space-y-2 ps-5 text-sm text-ink-800"><li>Accreditation as a MAGAS Elite Channel Partner</li><li>Revenue share of up to 50% on MAGAS-mandated projects and assignments</li></ul>
                <x-ui.button :href="url('magas-network?role=channel#apply')" class="mt-5 self-start">Become a Channel Partner</x-ui.button>
            </x-ui.card>
        </div>
        <p class="mt-3 text-xs text-ink-500">Terms and conditions apply.</p>
    </section>

    {{-- Directory --}}
    <section id="directory" class="mt-16 scroll-mt-24" aria-labelledby="dir-h">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="dir-h" class="text-display-md">Our clients and partners</h2>
            <form method="get" action="{{ url('magas-network') }}#directory" role="search" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $type === 'partner' ? 'partners' : 'clients' }}">
                <label for="n-q" class="sr-only">Search by name</label>
                <input id="n-q" name="q" value="{{ request('q') }}" placeholder="Search by name" class="field !py-2 text-sm">
                <x-ui.button type="submit" variant="secondary" size="sm">Search</x-ui.button>
            </form>
        </div>

        <div class="mt-4 flex gap-2" role="tablist" aria-label="Directory">
            @foreach (['client' => ['clients', 'Clients'], 'partner' => ['partners', 'Partners']] as $key => [$param, $label])
                <a href="{{ url('magas-network?tab='.$param) }}#directory" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}" class="tab">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
            @endforeach
        </div>

        <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @forelse ($members as $m)
                <li>
                    @php $tag = $m->website ? 'a' : 'div'; @endphp
                    <{{ $tag }} @if ($m->website) href="{{ $m->website }}" target="_blank" rel="noopener nofollow" @endif class="panel flex h-full flex-col items-center gap-3 p-4 text-center {{ $m->website ? 'panel-lift' : '' }}">
                        @if ($m->logoUrl())
                            <img src="{{ $m->logoUrl() }}" alt="" loading="lazy" class="h-14 w-full object-contain">
                        @else
                            <x-ui.monogram :name="$m->name" class="h-14 w-full text-xl !rounded-control" />
                        @endif
                        <span class="text-sm font-medium leading-5 text-ink-900">{{ $m->name }}</span>
                    </{{ $tag }}>
                </li>
            @empty
                <li class="col-span-full">
                    <x-ui.empty-state :title="request('q') ? 'No one matches that name' : ($type === 'partner' ? 'Partner listings are coming soon' : 'No clients listed yet')">
                        @if (request('q'))<a class="font-semibold text-brand-700 underline" href="{{ url('magas-network?tab='.($type === 'partner' ? 'partners' : 'clients')) }}#directory">Show everyone</a>.@else Elite members appear here once they have been evaluated and onboarded. <a class="font-semibold text-brand-700 underline" href="#apply">Apply to be listed</a>.@endif
                    </x-ui.empty-state>
                </li>
            @endforelse
        </ul>
        <div class="mt-6">{{ $members->fragment('directory')->links() }}</div>
    </section>

    {{-- How to join --}}
    <section class="mt-16" aria-labelledby="join-h">
        <h2 id="join-h" class="text-display-md">How to join</h2>
        <ol class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach ($steps as $i => [$head, $text])
                <li class="panel p-5"><span class="font-display text-display-md text-brand-600">{{ $i + 1 }}</span><p class="mt-2 font-semibold">{{ $head }}</p><p class="mt-1 text-sm text-ink-600">{{ $text }}</p></li>
            @endforeach
        </ol>
    </section>

    <section id="apply" class="mt-16 grid scroll-mt-24 gap-8 lg:grid-cols-2" aria-labelledby="apply-h">
        <div>
            <h2 id="apply-h" class="text-display-md">Apply to join</h2>
            <p class="mt-2 max-w-prose text-ink-600">Tell us about your experience and which role you want. We reply by email after evaluation.</p>
            <p class="mt-4 flex flex-wrap gap-2 text-sm">
                @foreach ($content['network']['roles'] as $key => $label)<a href="{{ url('magas-network?role='.$key.'#apply') }}" class="tab" aria-selected="{{ $role === $key ? 'true' : 'false' }}" @if ($role === $key) aria-current="true" @endif>{{ $label }}</a>@endforeach
            </p>
        </div>
        <div><x-flash /><x-lead-form :action="url('contact-us')" source="partner" button="Send application" :message="$roleName ? 'I would like to apply as a '.$roleName.'.' : null" /></div>
    </section>
</x-public-layout>
