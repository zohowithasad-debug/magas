@php
    $cta = url($page['cta']['url']);
    $tint = 'rounded-panel border border-ink-200 bg-paper p-6 sm:p-8';
    $card = 'panel p-5 text-start';
    $discounts = [3 => 0, 6 => 10, 9 => 15, 12 => 20];
    $browse = ['sme' => 'sme', 'premium' => 'pro-premium', 'opportunity' => 'opportunities', 'classifieds' => 'classifieds-general', 'whitepaper' => 'whitepaper-and-pr', 'blog' => 'blog'][$slug];
@endphp
<x-public-layout :title="$page['title']" :description="$page['meta']">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Advertise', url('advertising-products')], [$page['product'], null]]" />

    {{-- Hero --}}
    <section class="hero-surface grid items-center gap-6 rounded-panel border border-ink-200 p-6 sm:p-10 md:grid-cols-6">
        <div class="md:col-span-5">
            <p class="inline-flex rounded-full border border-ink-200 bg-white px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $page['eyebrow'] }}</p>
            <h1 class="mt-4 max-w-3xl text-display-lg">{{ $page['title'] }}</h1>
            <p class="mt-4 max-w-2xl leading-7 text-ink-800">{{ $page['lead'] }}</p>
            <p class="mt-6"><a href="{{ $cta }}" data-landing-cta class="btn btn-primary">{{ $page['cta']['label'] }} <x-ui.icon name="arrow-right" class="size-4" /></a> <a href="{{ url($browse) }}" class="btn btn-secondary">Browse listings</a></p>
            <p class="mt-4 text-sm text-ink-600">{{ $page['note'] }}</p>
        </div>
        <div class="hidden justify-self-end md:block"><span class="flex size-24 items-center justify-center rounded-panel bg-gradient-to-br from-ink-700 to-ink-950 text-white shadow-stamp-brand ring-1 ring-white/20"><x-ui.icon :name="$page['icon']" class="size-12" /></span></div>
    </section>

    {{-- The challenge --}}
    @isset($page['challenge'])
        <section class="mt-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $page['challenge']['eyebrow'] }}</p>
            <h2 class="mt-1 max-w-3xl text-display-md">{{ $page['challenge']['title'] }}</h2>
            <div class="mt-4 max-w-3xl space-y-3 leading-7 text-ink-800">@foreach ($page['challenge']['paragraphs'] as $para)<p>{{ $para }}</p>@endforeach</div>
            <ol class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($page['challenge']['points'] as [$head, $body])
                    <li class="{{ $card }}"><span class="font-display text-display-md text-brand-500">{{ sprintf('%02d', $loop->iteration) }}</span><h3 class="mt-1 font-display text-display-sm text-ink-900">{{ $head }}</h3><p class="mt-2 text-sm leading-6 text-ink-700">{{ $body }}</p></li>
                @endforeach
            </ol>
        </section>
    @endisset

    {{-- What you get --}}
    @isset($page['features'])
        <section class="mt-8 {{ $tint }}">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">What you get</p>
            <h2 class="mt-1 max-w-3xl text-display-md">{{ $page['features']['title'] }}</h2>
            <p class="mt-3 max-w-3xl leading-7 text-ink-800">{{ $page['features']['intro'] }}</p>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($page['features']['items'] as $item)
                    <li class="{{ $card }}"><h3 class="flex items-start gap-2 font-display text-display-sm text-ink-900"><span class="mt-2 size-2 shrink-0 rounded-full bg-brand-500"></span>{{ $item['title'] }}</h3><p class="mt-2 text-sm leading-6 text-ink-700">{{ $item['text'] }}</p></li>
                @endforeach
            </ul>
            <p class="mt-6"><a href="{{ $cta }}" class="btn btn-primary">{{ $page['cta']['label'] }}</a></p>
        </section>
    @endisset

    @isset($page['included'])
        <section class="mt-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">What's included</p>
            <h2 class="mt-1 text-display-md">{{ $page['included']['title'] }}</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($page['included']['items'] as $item)
                    <li class="{{ $card }}"><h3 class="font-display text-display-sm text-ink-900">{{ $item['title'] }}</h3><p class="mt-2 text-sm leading-6 text-ink-700">{{ $item['text'] }}</p></li>
                @endforeach
            </ul>
        </section>
    @endisset

    {{-- Pricing: pick a period and the total updates --}}
    @isset($page['pricing'])
        <section class="mt-8 {{ $tint }}" x-data="{ months: 3, base: {{ $page['pricing']['price'] }}, off: @js($discounts), get total() { return Math.round(this.base * (this.months / 3) * (1 - this.off[this.months] / 100)) } }">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">Pricing</p>
            <h2 class="mt-1 text-display-md">{{ $page['pricing']['title'] }}</h2>
            <p class="mt-3 max-w-3xl leading-7 text-ink-800">{{ $page['pricing']['text'] }}</p>
            <div class="mt-6 flex flex-wrap gap-2" role="radiogroup" aria-label="Listing period">
                @foreach ($discounts as $m => $off)
                    <button type="button" role="radio" :aria-checked="months === {{ $m }}" @click="months = {{ $m }}"
                            :class="months === {{ $m }} ? 'border-brand-500 bg-brand-500 text-white' : 'border-ink-200 bg-white text-ink-800 hover:border-brand-500'" class="rounded-full border px-4 py-2 text-sm font-medium transition-colors duration-150">{{ $m }} months @if ($off)<span class="text-xs opacity-80">save {{ $off }}%</span>@endif</button>
                @endforeach
            </div>
            <p class="mt-6 flex flex-wrap items-baseline gap-3"><span class="font-display text-display-lg text-ink-900" data-landing-price>$<span x-text="total">{{ $page['pricing']['price'] }}</span></span><span class="text-ink-700" x-text="'for ' + months + ' months'">{{ $page['pricing']['unit'] }}</span></p>
            @if ($page['pricing']['note'])<p class="mt-2 text-sm text-ink-600">{{ $page['pricing']['note'] }}</p>@endif
            <p class="mt-5"><a href="{{ $cta }}" class="btn btn-primary">{{ $page['cta']['label'] }}</a></p>
        </section>
    @endisset

    @isset($page['steps'])
        <section class="mt-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">How it works</p>
            <h2 class="mt-1 text-display-md">{{ $page['steps']['title'] }}</h2>
            <ol class="mt-6 grid gap-3 md:grid-cols-2">
                @foreach ($page['steps']['items'] as $step)
                    <li class="panel flex items-start gap-3 p-4 text-start"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-500 text-sm font-semibold text-white">{{ $loop->iteration }}</span><span class="pt-1 text-ink-800">{{ $step }}</span></li>
                @endforeach
            </ol>
        </section>
    @endisset

    @isset($page['compare'])
        <section class="mt-8 {{ $tint }}">
            <h2 class="text-display-md">{{ $page['compare']['title'] }}</h2>
            <div class="mt-6 relative overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-start text-sm">
                    <thead><tr>@foreach ($page['compare']['head'] as $h)<th scope="col" class="border-b border-ink-200 px-4 py-3 font-display text-ink-900 {{ $loop->last ? 'bg-brand-50 text-brand-700' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>@foreach ($page['compare']['rows'] as $row)<tr class="border-b border-ink-100">@foreach ($row as $cell)<td class="px-4 py-3 {{ $loop->first ? 'font-medium text-ink-900' : 'text-ink-700' }} {{ $loop->last ? 'bg-brand-50/60' : '' }}">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                </table>
            </div>
        </section>
    @endisset

    {{-- The MAGAS difference --}}
    @isset($page['difference'])
        <section class="mt-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">The MAGAS difference</p>
            <h2 class="mt-1 max-w-3xl text-display-md">{{ $page['difference']['title'] }}</h2>
            <p class="mt-3 max-w-3xl leading-7 text-ink-800">{{ $page['difference']['intro'] }}</p>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($page['difference']['items'] as $item)
                    <li class="{{ $card }}"><h3 class="font-display text-display-sm text-ink-900">{{ $item['title'] }}</h3><p class="mt-2 text-sm leading-6 text-ink-700">{{ $item['text'] }}</p></li>
                @endforeach
            </ul>
            @if ($page['difference']['closing'])<p class="mt-5 font-display text-display-sm text-brand-700">{{ $page['difference']['closing'] }}</p>@endif
        </section>
    @endisset

    {{-- Who it is for --}}
    @isset($page['audience'])
        <section class="mt-8 {{ $tint }}">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $page['audience']['list_title'] }}</p>
            <h2 class="mt-1 max-w-3xl text-display-md">{{ $page['audience']['title'] }}</h2>
            @if ($page['audience']['intro'])<p class="mt-3 max-w-3xl leading-7 text-ink-800">{{ $page['audience']['intro'] }}</p>@endif
            <ul class="mt-6 grid gap-x-8 gap-y-2 md:grid-cols-2">
                @foreach ($page['audience']['list'] as $line)<li class="flex items-start gap-2 text-ink-800"><span class="mt-2 size-2 shrink-0 rounded-full bg-verified"></span>{{ $line }}</li>@endforeach
            </ul>
            @isset($page['audience']['extra_list'])
                <h3 class="mt-6 font-display text-display-sm text-ink-900">{{ $page['audience']['extra_title'] }}</h3>
                <ul class="mt-3 flex flex-wrap gap-2">@foreach ($page['audience']['extra_list'] as $line)<li class="rounded-full border border-ink-200 bg-white px-3 py-1 text-sm text-ink-800">{{ $line }}</li>@endforeach</ul>
            @endisset
            @if ($page['audience']['industries'])<p class="mt-6 text-sm leading-6 text-ink-700"><strong class="text-ink-900">Industries served:</strong> {{ $page['audience']['industries'] }}</p>@endif
        </section>
    @endisset

    @isset($page['faq'])
        <section class="mt-8">
            <h2 class="text-display-md">Frequently asked questions</h2>
            <div class="mt-4"><x-ui.faq :items="collect($page['faq'])->map(fn ($f) => ['q' => $f[0], 'a' => $f[1]])->all()" /></div>
        </section>
    @endisset

    {{-- Final call --}}
    <section class="mt-8 rounded-panel bg-gradient-to-r from-ink-900 to-brand-700 p-8 text-center text-white sm:p-10">
        <h2 class="mx-auto max-w-3xl text-display-md !text-white">{{ $page['final']['title'] }}</h2>
        <p class="mx-auto mt-3 max-w-2xl leading-7 text-brand-50">{{ $page['final']['text'] }}</p>
        <p class="mt-6"><a href="{{ $cta }}" class="btn btn-primary">{{ $page['final']['cta'] }}</a></p>
    </section>
</x-public-layout>
