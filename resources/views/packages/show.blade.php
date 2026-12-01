@php $tone = 'opp-tone-'.(crc32($package->name) % 4); @endphp
<x-public-layout :title="$package->name">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Service packages', url('services-packages')], [$package->name, null]]" />
    <div class="grid gap-8 lg:grid-cols-3">
        <article class="min-w-0 lg:col-span-2">
            <header class="panel overflow-hidden !p-0">
                <div class="relative">
                    <div class="opp-cover {{ $tone }} !h-32 sm:!h-40"></div>
                    <span aria-hidden="true" class="opp-mark absolute bottom-0 start-6 z-20 flex size-16 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white text-brand-600 shadow-[0_16px_30px_-14px_rgb(22_29_69/0.65)]"><x-ui.icon name="box" class="size-8" /></span>
                </div>
                <div class="flex flex-wrap items-end justify-between gap-4 px-6 pb-6 pt-12">
                    <h1 class="text-display-lg">{{ $package->name }}</h1>
                    <div class="rounded-control border border-ink-100 bg-ink-50/70 px-4 py-2 text-end"><p class="text-[11px] font-medium uppercase tracking-wide text-ink-500">Starting from</p><p class="font-display text-xl font-semibold text-ink-900">{{ $package->currency }} {{ number_format($package->price) }}</p></div>
                </div>
            </header>
            <section class="panel mt-6 p-6" aria-labelledby="pkg-about">
                <h2 id="pkg-about" class="text-display-sm">What is included</h2>
                <div class="mt-3 max-w-prose whitespace-pre-line leading-7 text-ink-800">{{ $package->description }}</div>
            </section>
        </article>
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="search-card">
                <h2 class="text-display-sm">Enquire about this package</h2>
                <p class="mt-1 text-sm text-ink-600">Tell us who you are and we will get back to you.</p>
                <div class="mt-4"><x-flash /><x-lead-form :action="url('enquiry-store')" type="package" :id="$package->id" button="Send enquiry" /></div>
            </div>
            <x-ui.button variant="secondary" :href="url('services-packages')" class="w-full"><x-ui.icon name="chevron-left" class="size-4" />All service packages</x-ui.button>
        </aside>
    </div>
</x-public-layout>
