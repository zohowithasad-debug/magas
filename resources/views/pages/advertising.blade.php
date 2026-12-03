@php
    $ad = $content['advertise']; $plans = $ad['plans'];
    $tinted = 'rounded-panel bg-ink-50 p-6 sm:p-8';
    $outlined = 'rounded-panel border border-ink-200 bg-white p-6 sm:p-8';
@endphp
<x-public-layout title="Advertise on MAGAS" description="Compare the Standard, Premium and Elite plans and see what each product costs. Reach buyers across India and the GCC.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Advertise', null]]" />
    <x-ui.page-heading title="Advertise on MAGAS" lead="Pick a plan, create your listing and reach buyers across India and the GCC." icon="megaphone" />

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($content['trust'] as [$head, $text])
            <div class="panel p-5"><p class="font-display text-display-sm">{{ $head }}</p><p class="mt-1 text-sm text-ink-700">{{ $text }}</p></div>
        @endforeach
    </div>

    {{-- Plan comparison: every product, per plan --}}
    <section id="plans" class="mt-6 scroll-mt-24 {{ $tinted }}" x-data="{ plan: 'pu', open: null }" aria-labelledby="matrix-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 id="matrix-heading" class="text-display-md">Pick a product to advertise</h2>
            <p class="text-sm text-ink-600">{{ $ad['note'] }}</p>
        </div>

        {{-- Phones show one plan at a time --}}
        <div class="mt-5 flex gap-2 md:hidden" role="tablist" aria-label="Plans">
            @foreach ($plans as $p)
                <button type="button" role="tab" @click="plan = '{{ $p['key'] }}'" :aria-selected="plan === '{{ $p['key'] }}'" class="tab flex-1">{{ str($p['name'])->before(' ') }}</button>
            @endforeach
        </div>

        <div class="mt-5 overflow-clip rounded-panel border border-ink-200 bg-paper-raised" role="table" aria-label="Plan comparison">
            {{-- Header: stays under the site header while the rows scroll past --}}
            <div class="sticky top-[4.5rem] z-10 grid grid-cols-[1fr_auto] border-b border-ink-200 bg-paper-raised md:grid-cols-[1.3fr_1fr_1fr_1fr]" role="row">
                <div class="hidden p-5 md:block" role="columnheader"><span class="sr-only">Product</span></div>
                @foreach ($plans as $p)
                    <div role="columnheader" :class="plan === '{{ $p['key'] }}' ? '' : 'max-md:hidden'" class="p-5 max-md:col-span-2 {{ ! empty($p['featured']) ? 'band-dark text-white' : '' }}">
                        <p class="font-display text-display-sm {{ ! empty($p['featured']) ? 'text-white' : '' }}">{{ $p['name'] }}</p>
                        <p class="mt-1 flex items-baseline gap-1.5"><span class="font-display text-display-lg {{ ! empty($p['featured']) ? 'text-white' : '' }}">{{ $p['price'] }}</span><span class="text-xs {{ ! empty($p['featured']) ? 'text-ink-300' : 'text-ink-600' }}">{{ $p['period'] }}</span></p>
                    </div>
                @endforeach
            </div>

            {{-- Choose a plan right under its price (the same buttons are repeated under the table for phones) --}}
            <div class="hidden grid-cols-[1.3fr_1fr_1fr_1fr] border-b border-ink-200 md:grid" role="row">
                <div class="p-3"></div>
                @foreach ($plans as $p)
                    <div role="cell" class="p-3 text-center {{ ! empty($p['featured']) ? 'md:bg-ink-50' : '' }}">
                        <x-ui.button :variant="! empty($p['featured']) ? 'primary' : 'secondary'" size="sm" :href="url($p['href'])" class="w-full">{{ $p['cta'] }}</x-ui.button>
                    </div>
                @endforeach
            </div>

            {{-- Rows --}}
            @foreach ($ad['rows'] as $r => [$label, $productKey, $cells])
                @php $product = collect($content['products'])->firstWhere('name', $productKey); @endphp
                <div class="border-b border-ink-100 last:border-b-0" role="row">
                    <div class="grid grid-cols-[1fr_auto] items-center md:grid-cols-[1.3fr_1fr_1fr_1fr]">
                        <div role="rowheader" class="p-4 md:px-5">
                            <button type="button" class="flex items-center gap-2 text-start font-medium text-ink-900" @click="open = open === {{ $r }} ? null : {{ $r }}" :aria-expanded="open === {{ $r }}">
                                {{ $label }}
                                <svg class="size-4 shrink-0 text-ink-500 transition-transform duration-200 ease-out-strong" :class="open === {{ $r }} ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                        </div>
                        @foreach ($cells as $c => [$kind, $text])
                            @php $key = $plans[$c]['key']; $tone = ['free' => 'bg-verified-soft text-verified', 'included' => 'bg-ink-100 text-ink-700', 'price' => 'bg-ink-900 text-white', 'upgrade' => 'bg-pending-soft text-pending'][$kind]; @endphp
                            <div role="cell" :class="plan === '{{ $key }}' ? '' : 'max-md:hidden'" class="p-3 text-center md:p-4 {{ $plans[$c]['featured'] ?? false ? 'md:bg-ink-50' : '' }}">
                                <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $tone }}">{{ $text }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($product)
                        <div x-show="open === {{ $r }}" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" class="border-t border-ink-100 bg-ink-50 px-5 py-4 text-sm">
                            <p class="text-ink-700">{{ $product['for'] }}</p>
                            <ul class="mt-2 grid gap-x-6 gap-y-1 text-ink-800 md:grid-cols-2">@foreach ($product['features'] as $f)<li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500" aria-hidden="true"></span>{{ $f }}</li>@endforeach</ul>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- Footer: price note and call to action --}}
            <div class="grid grid-cols-[1fr_auto] border-t border-ink-200 md:grid-cols-[1.3fr_1fr_1fr_1fr]" role="row">
                <div class="hidden p-5 md:block"></div>
                @foreach ($plans as $p)
                    <div role="cell" :class="plan === '{{ $p['key'] }}' ? '' : 'max-md:hidden'" class="p-5 text-center max-md:col-span-2 {{ ! empty($p['featured']) ? 'md:bg-ink-50' : '' }}">
                        <p class="mb-3 text-sm font-medium text-ink-700">{{ $p['foot'] }}</p>
                        <x-ui.button :variant="! empty($p['featured']) ? 'primary' : 'secondary'" :href="url($p['href'])" class="w-full">{{ $p['cta'] }}</x-ui.button>
                    </div>
                @endforeach
            </div>
        </div>
        <p class="mt-3 text-xs text-ink-500">Prices are per listing period and exclude taxes. Select a row to see what is included.</p>
    </section>

    <section id="included" class="mt-6 scroll-mt-24 {{ $outlined }}">
        <h2 class="text-display-md">What each plan includes</h2>
        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            @foreach ($content['plans'] as $plan)
                <x-ui.card :class="! empty($plan['featured']) ? '!border-ink-900' : ''">
                    <h3 class="text-display-sm">{{ $plan['name'] }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-800">
                        @foreach ($plan['features'] as $f)
                            <li class="flex gap-2"><svg class="mt-0.5 size-4 shrink-0 text-verified" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 011.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>{{ $f }}</li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <section id="how" class="mt-6 scroll-mt-24 {{ $tinted }}">
        <h2 class="text-display-md">How it works</h2>
        <ol class="mt-5 grid gap-4 md:grid-cols-4">
            @foreach ($content['how_it_works'] as $i => [$head, $text])
                <li class="panel p-5"><span class="font-display text-display-md text-brand-600">{{ $i + 1 }}</span><p class="mt-2 font-semibold">{{ $head }}</p><p class="mt-1 text-sm text-ink-600">{{ $text }}</p></li>
            @endforeach
        </ol>
    </section>

    <section id="solutions" class="mt-6 scroll-mt-24 {{ $outlined }}">
        <h2 class="text-display-md">Procure advertising solutions</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($ad['solutions'] as [$name, $text, $was, $now])
                <x-ui.card class="flex flex-col">
                    <h3 class="text-display-sm">{{ $name }}</h3>
                    <p class="mt-1 flex-1 text-sm text-ink-600">{{ $text }}</p>
                    <p class="mt-4 flex items-baseline gap-2"><span class="font-display text-display-md">{{ $now }}</span><span class="text-xs text-ink-500">per month</span><s class="text-sm text-ink-400" aria-label="was {{ $was }}">{{ $was }}</s></p>
                    <x-ui.button variant="secondary" size="sm" :href="url('contact-us?service='.urlencode($name))" class="mt-4">Enquire now</x-ui.button>
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <section id="members" class="mt-6 scroll-mt-24 {{ $tinted }}">
        <h2 class="text-display-md">What members say</h2>
        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach ($content['testimonials'] as [$quote, $who])
                <figure class="panel flex flex-col p-5"><blockquote class="flex-1 text-ink-800">{{ $quote }}</blockquote><figcaption class="mt-3 text-sm font-semibold">{{ $who }}</figcaption></figure>
            @endforeach
        </div>
    </section>

    <section id="faq" class="mt-6 scroll-mt-24 {{ $outlined }}">
        <h2 class="mb-5 text-display-md">Frequently asked questions</h2>
        <x-ui.faq :items="$ad['faq']" />
    </section>

    <section class="mt-6 flex flex-col items-start justify-between gap-4 band-dark rounded-panel p-8 text-white sm:flex-row sm:items-center">
        <div><h2 class="font-display text-display-md text-white">Not sure which plan fits?</h2><p class="mt-1 text-ink-300">Tell us what you want to advertise and we will recommend one.</p></div>
        <x-ui.button :href="url('contact-us?service=Advertising+plan+advice')">Talk to us</x-ui.button>
    </section>

    <x-ui.jump-menu :items="['plans' => 'Plans', 'included' => 'Included', 'how' => 'How it works', 'solutions' => 'Solutions', 'members' => 'Members', 'faq' => 'FAQ']" />
</x-public-layout>
