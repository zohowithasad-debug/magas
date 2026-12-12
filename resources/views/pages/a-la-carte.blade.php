@php
    $names = array_keys($catalogue);
    // /services-ala-cart?type=1 to 4 opens Advisory, Corporate services, Capital or Technology, as on the live site.
    $active = $names[max(0, min(count($names) - 1, (int) request('type', 1) - 1))];
    $total = collect($catalogue)->flatten()->count();
@endphp
<x-public-layout title="Services à la carte" description="Pick a business service, from advisory and corporate services to capital and technology, and send an inquiry. We connect you with a provider.">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Services à la carte', null]]" />

    {{-- Hero: kept short so the picker is in view without scrolling --}}
    <section class="hero-surface relative overflow-hidden rounded-panel border border-ink-200 px-6 py-6 sm:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="inline-flex rounded-full border border-ink-200 bg-white px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-700">Pay only for what you need</p>
                <h1 class="mt-3 max-w-2xl text-display-lg">Services à la carte</h1>
                <p class="mt-2 max-w-2xl leading-7 text-ink-800">Pick the service you need and send an inquiry. We connect you with a provider in India or the GCC.</p>
            </div>
            <dl class="flex shrink-0 gap-6 text-center md:gap-8">
                <div><dd class="font-display text-display-md text-ink-900">{{ count($catalogue) }}</dd><dt class="text-xs text-ink-600">Categories</dt></div>
                <div><dd class="font-display text-display-md text-ink-900">{{ $total }}</dd><dt class="text-xs text-ink-600">Services</dt></div>
                <div><dd class="font-display text-display-md text-ink-900">2010</dd><dt class="text-xs text-ink-600">Since</dt></div>
            </dl>
        </div>
    </section>

    <section class="mt-6" aria-label="Pick a service">
        <x-ui.service-picker :catalogue="$catalogue" :details="$details" :active="$active" />
    </section>

    {{-- How it works --}}
    <section class="mt-12 rounded-panel border border-ink-200 bg-paper p-6 sm:p-8">
        <h2 class="text-display-md">How it works</h2>
        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([['Pick a service', 'Choose a category and the service you need, or search for it.'], ['Send an inquiry', 'Tell us a little about your business. It takes a minute, right here on the page.'], ['Meet your provider', 'We connect you with a suitable provider and you take it from there.']] as [$head, $body])
                <li class="flex items-start gap-4"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-500 font-display text-display-sm text-white">{{ $loop->iteration }}</span><div><h3 class="font-display text-display-sm text-ink-900">{{ $head }}</h3><p class="mt-1 text-sm leading-6 text-ink-700">{{ $body }}</p></div></li>
            @endforeach
        </ol>
    </section>

    {{-- Not listed --}}
    <section class="mt-8 flex flex-col items-start justify-between gap-4 rounded-panel bg-gradient-to-r from-ink-900 to-brand-700 p-6 text-white sm:flex-row sm:items-center sm:p-8">
        <div><h2 class="text-display-md !text-white">Can&rsquo;t find what you need?</h2><p class="mt-1 text-brand-50">Describe it and we will look for a provider who can help.</p></div>
        <button type="button" class="btn btn-primary shrink-0" @click="$dispatch('open-inquiry', { service: 'Other service' })" x-data>Send a custom inquiry</button>
    </section>
</x-public-layout>
