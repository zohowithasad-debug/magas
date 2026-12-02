@php $a = $content['about']; @endphp
<x-public-layout :title="$a['seo_title']" :description="$a['seo_description']">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['About us', null]]" />

    {{-- Intro --}}
    <section class="grid items-center gap-8 hero-surface rounded-panel border border-ink-200 p-6 sm:p-10 lg:grid-cols-5">
        <div class="lg:col-span-3">
            <h1 class="text-display-lg sm:text-display-xl">About MAGAS</h1>
            <p class="mt-3 font-display text-display-md text-ink-800">{{ $a['tagline'][0] }} {{ $a['tagline'][1] }}</p>
            <p class="mt-5 max-w-prose text-lg leading-8 text-ink-800">{{ $a['blurb'] }}</p>
        </div>
        <x-ui.corridor-hero icon="globe" class="hidden lg:col-span-2 lg:flex" />
    </section>

    {{-- Service Media --}}
    <section class="mt-12 band-dark rounded-panel p-8 text-white sm:p-12" aria-labelledby="sm-h">
        <h2 id="sm-h" class="font-display text-display-lg text-white">We defined the concept of "Service Media"</h2>
        <blockquote class="mt-5 max-w-prose text-lg leading-8 text-ink-100">{{ $a['definition'] }}</blockquote>
        @foreach ($a['definition_note'] as $note)<p class="mt-3 max-w-prose text-ink-300">{{ $note }}</p>@endforeach
    </section>

    {{-- 360 ecosystem: six modules around one centre --}}
    <section class="mt-16" aria-labelledby="eco-h">
        <h2 id="eco-h" class="text-center text-display-md">{{ $a['ecosystem']['title'] }}</h2>
        @php $mods = $a['ecosystem']['modules']; @endphp
        <div class="mt-8 grid items-center gap-5 lg:grid-cols-[1fr_auto_1fr]">
            @foreach ([array_slice($mods, 0, 3), null, array_slice($mods, 3, 3)] as $column)
                @if ($column === null)
                    <div class="mx-auto flex size-64 flex-col items-center justify-center rounded-full border-2 border-dashed border-ink-300 bg-paper-raised p-6 text-center lg:order-none" role="img" aria-label="360 degree business ecosystem: {{ $a['ecosystem']['centre'] }}">
                        <span class="font-display text-[3.5rem] font-bold leading-none text-ink-900">360°</span>
                        <span class="mt-1 text-sm font-semibold text-ink-700">Your business ecosystem</span>
                        <span class="mt-2 text-xs text-ink-600">{{ $a['ecosystem']['centre'] }}</span>
                    </div>
                @else
                    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1">
                        @foreach ($column as [$name, $icon, $text])
                            <li class="panel flex gap-4 p-5">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-panel bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" class="size-6" /></span>
                                <div><h3 class="font-display text-display-sm">{{ $name }}</h3><p class="mt-1 text-sm leading-6 text-ink-700">{{ $text }}</p></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </div>
    </section>

    {{-- Why MAGAS stands out: Service Media vs social media --}}
    <section class="mt-16" aria-labelledby="why-h">
        <h2 id="why-h" class="text-display-md">Why MAGAS stands out</h2>
        <p class="mt-3 max-w-prose leading-7 text-ink-700">{{ $a['comparison']['intro'] }}</p>

        <div class="mt-6 overflow-hidden rounded-panel border border-ink-200 bg-paper-raised" role="table" aria-label="MAGAS Service Media compared with social media">
            <div class="hidden grid-cols-[1fr_1.4fr_1.4fr] border-b border-ink-200 md:grid" role="row">
                <div class="p-4" role="columnheader"><span class="sr-only">What matters</span></div>
                <div class="bg-ink-900 p-4 font-display text-display-sm text-white" role="columnheader">MAGAS Service Media</div>
                <div class="p-4 font-display text-display-sm text-ink-600" role="columnheader">Social media</div>
            </div>
            @foreach ($a['comparison']['rows'] as [$what, $us, $them])
                <div class="grid border-b border-ink-100 last:border-b-0 md:grid-cols-[1fr_1.4fr_1.4fr]" role="row">
                    <div class="p-4 font-semibold text-ink-900 md:py-5" role="rowheader">{{ $what }}</div>
                    <div class="px-4 pb-3 text-sm leading-6 text-ink-800 md:bg-ink-50 md:py-5" role="cell"><span class="mb-0.5 block text-xs font-semibold text-brand-700 md:hidden">MAGAS Service Media</span>{{ $us }}</div>
                    <div class="px-4 pb-4 text-sm leading-6 text-ink-600 md:py-5" role="cell"><span class="mb-0.5 block text-xs font-semibold text-ink-500 md:hidden">Social media</span>{{ $them }}</div>
                </div>
            @endforeach
        </div>
        <p class="mt-5 max-w-prose leading-7 text-ink-700">{{ $a['comparison']['outro'] }}</p>
    </section>

    {{-- USP --}}
    <section class="mt-16 hero-surface rounded-panel border border-ink-200 px-6 py-12 text-center sm:px-12" aria-labelledby="usp-h">
        <h2 id="usp-h" class="text-sm font-semibold text-ink-600">{{ $a['usp']['title'] }}</h2>
        <blockquote class="mx-auto mt-4 max-w-3xl font-display text-display-lg text-ink-900 sm:text-display-xl">{{ $a['usp']['quote'] }}</blockquote>
    </section>

    {{-- Who it helps --}}
    <section class="mt-16" aria-labelledby="helps-h">
        <h2 id="helps-h" class="text-display-md">How MAGAS helps</h2>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($a['audiences'] as [$who, $icon, $what])
                <li class="panel p-5">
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
    <section class="mt-16 grid gap-6 rounded-panel border border-ink-200 bg-ink-100/70 p-6 backdrop-blur sm:p-10 lg:grid-cols-3" aria-labelledby="proj-h">
        <h2 id="proj-h" class="text-display-md">For investors</h2>
        <div class="lg:col-span-2">
            <p class="max-w-prose leading-7 text-ink-800">{{ $a['projects'] }}</p>
            <x-ui.button variant="secondary" :href="'mailto:'.config('content.contact.email')" class="mt-5">Email {{ config('content.contact.email') }}</x-ui.button>
        </div>
    </section>

    <section class="mt-16">
        <div class="flex items-end justify-between gap-3"><h2 class="text-display-md">Frequently asked questions</h2><x-ui.button variant="ghost" size="sm" :href="url('Faq')">All {{ count($content['faq']) }} questions</x-ui.button></div>
        <div class="mt-5"><x-ui.faq :items="array_slice($content['faq'], 0, 6)" /></div>
    </section>

    <section class="mt-16 flex flex-col items-start justify-between gap-4 band-dark rounded-panel p-8 text-white sm:flex-row sm:items-center">
        <div><h2 class="font-display text-display-md text-white">Ready to put your business on MAGAS?</h2><p class="mt-1 text-ink-300">Sign up free and post your first listing in minutes.</p></div>
        <div class="flex flex-wrap gap-3"><x-ui.button :href="route('register')">Sign up free</x-ui.button><x-ui.button variant="secondary" :href="url('advertising-products')" class="!border-white !bg-transparent !text-white hover:!bg-white hover:!text-ink-900">See plans</x-ui.button></div>
    </section>
</x-public-layout>
