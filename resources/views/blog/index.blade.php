@php $page = config('content.listing_pages.'.$kind); @endphp
<x-public-layout :title="$page['title']" :description="\Illuminate\Support\Str::limit($page['paras'][0] ?? $page['title'], 150)">
    <x-ui.breadcrumb :items="[['Home', url('/')], [$title, null]]" />
    <x-ui.page-hero :page="$page" />
    <h2 class="mt-12 text-center text-display-md">{{ $page['list_heading'] }}</h2>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-control border border-white/80 bg-white/70 px-4 py-2.5 shadow-[0_10px_30px_-20px_rgb(22_29_69/0.4)] backdrop-blur">
        <p class="text-sm text-ink-700">{{ number_format($posts->total()) }} {{ Str::plural('result', $posts->total()) }}</p>
        <x-ui.button size="sm" :href="route('dashboard.ads.index')">{{ $page['post'] }}</x-ui.button>
    </div>
    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($posts as $p)
            <x-ui.post-card :post="$p" :index="$loop->index" />
        @empty
            <x-ui.empty-state title="Nothing here yet" class="sm:col-span-2 lg:col-span-3" />
        @endforelse
        <x-ui.fill-tile :count="$posts->count()" title="Have something to share?" text="Publish your story to readers across India and the GCC." :href="route('dashboard.ads.index')" :button="$page['post']" icon="pen" />
    </div>
    <div class="mt-8">{{ $posts->links() }}</div>
    <x-ui.seo-text :page="$page" />
</x-public-layout>
