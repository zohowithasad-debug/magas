@php
    $a = $content['about'];
    $eyebrow = 'inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-700 before:size-1.5 before:rounded-full before:bg-brand-500';
@endphp
<x-public-layout :title="$a['seo_title']" :description="$a['seo_description']">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['About us', null]]" />

    {{-- Intro --}}
    <section class="relative isolate grid items-center gap-8 overflow-hidden hero-surface rounded-panel border border-ink-200 p-6 sm:p-10 lg:grid-cols-5">
        <div class="pointer-events-none absolute -end-24 -top-24 -z-10 size-96 rounded-full bg-brand-300/40 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 start-1/3 -z-10 size-80 rounded-full bg-verified/10 blur-3xl" aria-hidden="true"></div>
        <div class="lg:col-span-3">
            <span class="inline-flex -rotate-2 items-center gap-1.5 rounded-full bg-brand-500 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white shadow-stamp-brand">#Servicemedia</span>
            <h1 class="mt-4 bg-gradient-to-br from-ink-950 via-ink-900 to-brand-700 bg-clip-text text-display-lg text-transparent sm:text-display-xl">About MAGAS</h1>
            <p class="mt-3 font-display text-display-md text-ink-800">
                <span class="text-ink-500">{{ $a['tagline'][0] }}</span>
                <span class="relative inline-block text-brand-700">{{ $a['tagline'][1] }}
                    <svg class="absolute -bottom-2 start-0 h-2 w-full text-brand-500/70" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 8c30-8 60 6 96-2s64 4 100-2" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                </span>
            </p>
            @php
                $lead = \Illuminate\Support\Str::before($a['blurb'], '. ').'.';
                $rest = trim(\Illuminate\Support\Str::after($a['blurb'], '. '));
            @endphp
            <p class="mt-6 max-w-prose text-xl font-medium leading-8 text-ink-900">{{ $lead }}</p>
            <p class="mt-3 max-w-prose leading-7 text-ink-700">{{ $rest }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button :href="url('services-ala-cart')">Explore services</x-ui.button>
                <x-ui.button variant="secondary" :href="url('magas-network#apply')">Join the Elite Network</x-ui.button>
            </div>
            <dl class="mt-7 grid max-w-xl grid-cols-1 gap-3 text-sm sm:grid-cols-3 [&>div]:rounded-panel [&>div]:border [&>div]:border-ink-200 [&>div]:bg-white/80 [&>div]:p-3.5 [&>div]:shadow-stamp [&>div]:backdrop-blur">
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-500">Serving businesses since</dt><dd class="font-display text-display-sm text-ink-900">2010</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-500">Where</dt><dd class="font-display text-display-sm text-ink-900">India &amp; the GCC</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-ink-500">Services to order</dt><dd class="font-display text-display-sm text-ink-900">{{ collect(config('content.service_catalogue'))->flatten()->count() }}</dd></div>
            </dl>
        </div>
        {{-- Decorative: a globe with the three things MAGAS does drifting around it --}}
        <div class="relative mx-auto hidden size-72 lg:col-span-2 lg:block" aria-hidden="true">
            <div class="absolute inset-10 rounded-full bg-brand-500/25 blur-3xl"></div>
            <div class="orbit-ring absolute inset-0 rounded-full border-2 border-dashed border-brand-300"></div>
            <div class="orbit-ring-rev absolute inset-8 rounded-full border border-dashed border-ink-300"></div>
            <div class="absolute inset-[4.5rem] flex items-center justify-center rounded-full bg-gradient-to-br from-brand-500 via-brand-700 to-ink-900 text-white shadow-stamp-brand"><x-ui.icon name="globe" class="size-12" /></div>
            <span class="float-y absolute start-0 top-8 flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink-900 shadow-stamp"><x-ui.icon name="megaphone" class="size-4 text-brand-600" />Leads</span>
            <span class="float-y absolute end-0 top-28 flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink-900 shadow-stamp [animation-delay:-2s]"><x-ui.icon name="briefcase" class="size-4 text-verified" />Services</span>
            <span class="float-y absolute bottom-6 start-8 flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink-900 shadow-stamp [animation-delay:-4s]"><x-ui.icon name="award" class="size-4 text-pending" />Network</span>
        </div>
    </section>

    {{-- Service Media --}}
    <section id="service-media" class="relative isolate mt-12 scroll-mt-24 overflow-hidden band-dark rounded-panel p-8 text-white sm:p-12" aria-labelledby="sm-h">
        <div class="pointer-events-none absolute -start-20 -top-20 -z-10 size-96 rounded-full bg-brand-500/30 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 end-1/4 -z-10 size-72 rounded-full bg-verified/15 blur-3xl" aria-hidden="true"></div>
        <span class="pointer-events-none absolute -bottom-10 end-6 -z-10 select-none font-display text-[18rem] font-bold leading-none text-white/[0.04]" aria-hidden="true">#</span>
        <div class="grid items-center gap-10 lg:grid-cols-[1fr_auto]">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-100">Our concept</span>
                <h2 id="sm-h" class="mt-4 font-display text-display-lg text-white">We defined the concept of "Service Media"</h2>
                <blockquote class="mt-5 max-w-prose border-s-4 border-brand-400 ps-5 text-lg leading-8 text-ink-100">{{ $a['definition'] }}</blockquote>
                @foreach ($a['definition_note'] as $note)<p class="mt-3 max-w-prose text-ink-300">{{ $note }}</p>@endforeach
            </div>
            <div class="hidden rotate-2 rounded-panel bg-white p-7 text-center shadow-stamp transition-transform duration-300 ease-out-strong hover:rotate-0 motion-reduce:transition-none lg:block" aria-hidden="true">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">It's not</p>
                <p class="mt-1 font-display text-display-md text-ink-400 line-through decoration-brand-500 decoration-[3px]">Social media</p>
                <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-ink-500">It's</p>
                <p class="mt-1 font-display text-display-lg text-brand-700">#Servicemedia</p>
            </div>
        </div>
    </section>

    {{-- 360 ecosystem: six modules around one centre --}}
    <section id="ecosystem" class="relative mt-16 scroll-mt-24 overflow-hidden rounded-panel bg-gradient-to-b from-ink-50 to-white p-6 ring-1 ring-ink-200 sm:p-10" aria-labelledby="eco-h">
        <div class="text-center"><span class="{{ $eyebrow }}">The platform</span><h2 id="eco-h" class="mt-3 text-display-md">{{ $a['ecosystem']['title'] }}</h2></div>
        @php
            $mods = $a['ecosystem']['modules'];
            $moduleLinks = ['advertising-products', 'opportunities', 'magas-network', 'blog', 'services-ala-cart', 'solutions'];
            $tones = ['bg-brand-50 text-brand-600', 'bg-verified-soft text-verified', 'bg-pending-soft text-pending', 'bg-ink-100 text-ink-800', 'bg-brand-100 text-brand-700', 'bg-verified-soft text-verified'];
        @endphp
        <div class="mt-8 grid items-center gap-5 lg:grid-cols-[1fr_auto_1fr]">
            @foreach ([array_slice($mods, 0, 3), null, array_slice($mods, 3, 3)] as $col => $column)
                @if ($column === null)
                    <div class="relative mx-auto flex size-72 items-center justify-center" role="img" aria-label="360 degree business ecosystem: {{ $a['ecosystem']['centre'] }}">
                        <div class="orbit-ring absolute inset-0 rounded-full border-2 border-dashed border-brand-300" aria-hidden="true"></div>
                        <div class="orbit-ring-rev absolute inset-5 rounded-full border border-dashed border-ink-300" aria-hidden="true"></div>
                        <div class="relative flex size-52 flex-col items-center justify-center rounded-full bg-gradient-to-br from-brand-500 via-brand-700 to-ink-900 p-6 text-center text-white shadow-stamp-brand">
                            <span class="font-display text-[3.5rem] font-bold leading-none">360°</span>
                            <span class="mt-1 text-sm font-semibold">Your business ecosystem</span>
                            <span class="mt-2 text-xs text-brand-100">{{ $a['ecosystem']['centre'] }}</span>
                        </div>
                    </div>
                @else
                    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1">
                        @foreach ($column as $n => [$name, $icon, $text])
                            <li class="panel panel-lift">
                                <a href="{{ url($moduleLinks[$col === 0 ? $n : 3 + $n]) }}" class="group/link flex gap-4 p-5 text-inherit no-underline">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-panel {{ $tones[$col === 0 ? $n : 3 + $n] }}"><x-ui.icon :name="$icon" class="size-6" /></span>
                                    <div><h3 class="font-display text-display-sm">{{ $name }}<x-ui.icon name="arrow-right" class="ms-1.5 inline size-4 -translate-x-1 text-brand-600 opacity-0 transition-[transform,opacity] duration-150 group-hover/link:translate-x-0 group-hover/link:opacity-100 group-focus-visible/link:translate-x-0 group-focus-visible/link:opacity-100 motion-reduce:transition-none" /></h3><p class="mt-1 text-sm leading-6 text-ink-700">{{ $text }}</p></div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>
    </section>

    {{-- Why MAGAS stands out: Service Media vs social media --}}
    <section id="why-magas" class="mt-16 scroll-mt-24 rounded-panel border border-ink-200 bg-white p-6 sm:p-10" aria-labelledby="why-h">
        <span class="{{ $eyebrow }}">The difference</span>
        <h2 id="why-h" class="mt-3 text-display-md">Why MAGAS stands out</h2>
        <div class="mt-3 grid items-center gap-6 lg:grid-cols-[1fr_auto]">
            <p class="max-w-prose leading-7 text-ink-700">{{ $a['comparison']['intro'] }}</p>
            <div class="flex items-center gap-4 rounded-panel border border-brand-200 bg-gradient-to-br from-brand-50 to-white px-6 py-4 shadow-stamp">
                <span class="font-display text-[3rem] font-bold leading-none text-brand-700">{{ count($a['comparison']['rows']) }}</span>
                <span class="text-sm font-semibold leading-5 text-ink-800">ways MAGAS<br>differs from<br>social media</span>
            </div>
        </div>

        @php $rowIcons = ['target', 'shield', 'inbox', 'box', 'card', 'globe', 'users', 'award']; @endphp
        <div class="mt-8" role="table" aria-label="MAGAS Service Media compared with social media">
            <div class="sticky top-14 z-10 -mx-2 hidden grid-cols-[1fr_10rem_1fr] items-center gap-4 rounded-2xl bg-white/90 px-2 py-2 backdrop-blur md:grid" role="row">
                <div class="rounded-2xl bg-gradient-to-r from-brand-700 to-brand-500 px-6 py-3 text-center font-display text-display-sm text-white shadow-stamp-brand" role="columnheader">MAGAS Service Media</div>
                <div class="text-center" aria-hidden="true"><span class="inline-flex size-11 items-center justify-center rounded-full bg-white font-display text-sm font-bold text-brand-700 shadow-stamp">VS</span></div>
                <div class="rounded-2xl bg-ink-100 px-6 py-3 text-center font-display text-display-sm text-ink-600" role="columnheader">Social media</div>
            </div>
            @foreach ($a['comparison']['rows'] as $r => [$what, $us, $them])
                <div class="group/row mt-4 grid items-center gap-2 border-b border-ink-100 pb-4 last:border-b-0 md:mt-3 md:grid-cols-[1fr_10rem_1fr] md:gap-4 md:border-0 md:pb-0" role="row">
                    <div class="flex items-center gap-3 font-semibold text-ink-900 md:col-start-2 md:row-start-1 md:flex-col md:gap-1 md:text-center md:text-sm" role="rowheader">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600" aria-hidden="true"><x-ui.icon :name="$rowIcons[$r % count($rowIcons)]" class="size-5" /></span>{{ $what }}
                    </div>
                    <div class="flex items-start gap-3 rounded-2xl bg-gradient-to-r from-brand-700 to-brand-500 px-5 py-3 text-sm leading-6 text-white transition-[transform,box-shadow] duration-200 ease-out-strong group-hover/row:-translate-x-1 group-hover/row:shadow-stamp-brand motion-reduce:transition-none md:col-start-1 md:row-start-1 md:flex-row-reverse md:text-end" role="cell"><svg class="mt-0.5 size-5 shrink-0 text-white" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="10" fill="currentColor" fill-opacity=".25"/><path d="M6 10.5l2.5 2.5L14 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><span class="mb-0.5 block text-xs font-semibold text-brand-100 md:hidden">MAGAS Service Media</span>{{ $us }}</span></div>
                    <div class="flex items-start gap-3 rounded-2xl bg-ink-100 px-5 py-3 text-sm leading-6 text-ink-700 transition-transform duration-200 ease-out-strong group-hover/row:translate-x-1 motion-reduce:transition-none md:col-start-3 md:row-start-1" role="cell"><svg class="mt-0.5 size-5 shrink-0 text-ink-400" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="10" fill="currentColor" fill-opacity=".25"/><path d="M7 7l6 6M13 7l-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span><span class="mb-0.5 block text-xs font-semibold text-ink-500 md:hidden">Social media</span>{{ $them }}</span></div>
                </div>
            @endforeach
        </div>
        <div class="mt-8 flex flex-col items-start justify-between gap-4 rounded-panel bg-ink-50 p-6 ring-1 ring-ink-200 sm:flex-row sm:items-center">
            <p class="max-w-prose leading-7 text-ink-800">{{ $a['comparison']['outro'] }}</p>
            <x-ui.button :href="url('advertising-products')" class="shrink-0">See the plans</x-ui.button>
        </div>
    </section>

    {{-- USP --}}
    <section class="relative isolate mt-16 overflow-hidden band-dark rounded-panel px-6 py-16 text-center text-white sm:px-12" aria-labelledby="usp-h">
        <div class="pointer-events-none absolute start-1/2 top-0 -z-10 size-[28rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-500/40 blur-3xl" aria-hidden="true"></div>
        <span class="block font-display text-[7rem] leading-[0.6] text-brand-400" aria-hidden="true">“</span>
        <h2 id="usp-h" class="mt-6 text-xs font-semibold uppercase tracking-wider text-brand-100">{{ $a['usp']['title'] }}</h2>
        <blockquote class="mx-auto mt-5 max-w-3xl font-display text-display-lg text-white sm:text-display-xl">{{ $a['usp']['quote'] }}</blockquote>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-ui.button :href="url('advertising-products')">Start advertising</x-ui.button>
            <x-ui.button variant="secondary" :href="url('contact-us?service=About+MAGAS')" class="!border-white/40 !bg-transparent !text-white hover:!bg-white/10">Talk to us</x-ui.button>
        </div>
    </section>

    {{-- Who it helps --}}
    <section id="who-we-help" class="mt-16 scroll-mt-24 rounded-panel bg-ink-50 p-6 sm:p-10" aria-labelledby="helps-h">
        <span class="{{ $eyebrow }}">Who it is for</span>
        <h2 id="helps-h" class="mt-3 text-display-md">How MAGAS helps</h2>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($a['audiences'] as [$who, $icon, $what])
                <li class="panel panel-lift p-5">
                    <span class="flex size-11 items-center justify-center rounded-panel bg-gradient-to-br from-ink-700 to-ink-950 text-white shadow-[0_10px_20px_-10px_rgb(70_90_205/0.7)] ring-1 ring-brand-500/40"><x-ui.icon :name="$icon" class="size-5" /></span>
                    <h3 class="mt-4 font-display text-display-sm">{{ $who }}</h3>
                    <p class="mt-1 text-sm leading-6 text-ink-700">{{ $what }}</p>
                </li>
            @endforeach
            <li class="flex flex-col justify-between rounded-panel border border-dashed border-ink-300 p-5">
                <p class="font-display text-display-sm">Not on the list?</p>
                <p class="mt-1 text-sm text-ink-600">Tell us what you need and we will point you the right way.</p>
                <x-ui.button variant="secondary" size="sm" :href="url('contact-us?service=About+MAGAS')" class="mt-4 self-start">Contact us</x-ui.button>
            </li>
        </ul>
    </section>

    {{-- Investors --}}
    <section id="investors" class="mt-16 scroll-mt-24 grid gap-6 rounded-panel border border-ink-200 bg-ink-100/70 p-6 backdrop-blur sm:p-10 lg:grid-cols-3" aria-labelledby="proj-h">
        <h2 id="proj-h" class="text-display-md">For investors</h2>
        <div class="lg:col-span-2">
            <p class="max-w-prose leading-7 text-ink-800">{{ $a['projects'] }}</p>
            <x-ui.button variant="secondary" :href="'mailto:'.config('content.contact.email')" class="mt-5">Email {{ config('content.contact.email') }}</x-ui.button>
        </div>
    </section>

    <section id="faq" class="mt-16 scroll-mt-24">
        <div class="flex items-end justify-between gap-3"><h2 class="text-display-md">Frequently asked questions</h2><x-ui.button variant="ghost" size="sm" :href="url('Faq')">All {{ count($content['faq']) }} questions</x-ui.button></div>
        <div class="mt-5"><x-ui.faq :items="array_slice($content['faq'], 0, 6)" /></div>
    </section>

    <section class="mt-16 flex flex-col items-start justify-between gap-4 band-dark rounded-panel p-8 text-white sm:flex-row sm:items-center">
        <div><h2 class="font-display text-display-md text-white">Ready to put your business on MAGAS?</h2><p class="mt-1 text-ink-300">Sign up free and post your first listing in minutes.</p></div>
        <div class="flex flex-wrap gap-3"><x-ui.button :href="route('register')">Sign up free</x-ui.button><x-ui.button variant="secondary" :href="url('advertising-products')" class="!border-white !bg-transparent !text-white hover:!bg-white hover:!text-ink-900">See plans</x-ui.button></div>
    </section>

    <x-ui.jump-menu :items="['service-media' => 'Service Media', 'ecosystem' => 'Ecosystem', 'why-magas' => 'Why MAGAS', 'who-we-help' => 'Who we help', 'investors' => 'Investors', 'faq' => 'FAQ']" />
</x-public-layout>
