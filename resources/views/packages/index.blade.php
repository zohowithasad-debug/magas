<x-public-layout title="Service packages">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Service packages', null]]" />
    <x-ui.page-heading title="Service packages" lead="Fixed-scope services from providers across India and the GCC." icon="box" />
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($packages as $p)
            @php $tone = 'opp-tone-'.(crc32($p->name) % 4); @endphp
            <div data-reveal style="--d: {{ min($loop->index, 8) * 50 }}ms" class="h-full">
                <a href="{{ url('services-packages/'.$p->slug) }}" class="opp-card panel panel-lift group flex h-full flex-col overflow-hidden !p-0">
                    <div class="relative">
                        <div class="opp-cover {{ $tone }} !h-24">
                            <div class="relative z-10 flex items-start justify-end p-3"><span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-ink-900 shadow-sm">From {{ $p->currency }} {{ number_format($p->price) }}</span></div>
                        </div>
                        <span aria-hidden="true" class="opp-mark absolute bottom-0 start-4 z-20 flex size-12 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white text-brand-600 shadow-[0_12px_24px_-12px_rgb(22_29_69/0.6)]"><x-ui.icon name="box" class="size-6" /></span>
                    </div>
                    <div class="flex flex-1 flex-col px-4 pb-4 pt-8">
                        <h2 class="font-display text-display-sm text-ink-900 transition-colors duration-200 group-hover:text-brand-700">{{ $p->name }}</h2>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-ink-700">{{ $p->description }}</p>
                        <p class="meta-row !mt-4"><span class="text-ink-500">Fixed scope</span><span class="inline-flex items-center gap-1 font-semibold text-brand-700">View package<x-ui.icon name="arrow-right" class="size-3.5 transition-transform duration-200 ease-out-strong group-hover:translate-x-1" /></span></p>
                    </div>
                </a>
            </div>
        @empty
            <x-ui.empty-state title="No service packages yet" class="sm:col-span-2 lg:col-span-3" />
        @endforelse
        <x-ui.fill-tile :count="$packages->count()" title="Need something custom?" text="Tell us what you need and we will connect you with a provider." :href="url('contact-us?service=Service+package')" button="Request a service" icon="briefcase" />
    </div>
    <div class="mt-8">{{ $packages->links() }}</div>
</x-public-layout>
