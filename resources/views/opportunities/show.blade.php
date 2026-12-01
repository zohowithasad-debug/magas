@php
    $hasRange = $item->investment_min && $item->investment_max;
    $initials = collect(preg_split('/[\s,&]+/', trim($item->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tone = 'opp-tone-'.(crc32($item->title) % 4);
    $isNew = $item->created_at?->gt(now()->subDays(14));
    $facts = array_values(array_filter([
        $hasRange ? ['Investment', number_format($item->investment_min).' to '.number_format($item->investment_max), 'card'] : null,
        ['Industry', $item->industry?->name ?? 'General', 'briefcase'],
        $item->country ? ['Location', $item->country->name, 'pin'] : null,
        $item->category ? ['Category', $item->category->name, 'box'] : null,
    ]));
@endphp
<x-public-layout :title="$item->title" :description="\Illuminate\Support\Str::limit($item->summary, 150)">
    <x-ui.breadcrumb :items="[['Home', url('/')], ['Opportunities', url('opportunities')], [\Illuminate\Support\Str::limit($item->title, 40), null]]" />

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="min-w-0 lg:col-span-2">
            {{-- Header: gradient cover, floating monogram tile, title and quick facts --}}
            <header class="panel overflow-hidden !p-0" data-reveal>
                <div class="relative">
                    <div class="opp-cover {{ $tone }} !h-36 sm:!h-44">
                        <div class="relative z-10 flex items-start justify-between gap-2 p-4">
                            @if ($isNew)<span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm">New</span>@else<span></span>@endif
                            @if ($item->country)<span class="inline-flex items-center gap-1.5 rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-medium text-white backdrop-blur-md"><x-ui.icon name="pin" class="size-3.5" />{{ $item->country->name }}</span>@endif
                        </div>
                    </div>
                    <span aria-hidden="true" class="opp-mark absolute bottom-0 start-6 z-20 flex size-20 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white font-display text-3xl font-bold text-ink-900 shadow-[0_18px_34px_-14px_rgb(22_29_69/0.65)]">{{ $initials }}</span>
                </div>
                <div class="px-6 pb-6 pt-14">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge>{{ $item->industry?->name ?? 'General' }}</x-ui.badge>
                        @if ($item->category)<x-ui.badge>{{ $item->category->name }}</x-ui.badge>@endif
                        <span class="flex items-center gap-1 text-xs text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($item->views) }} views</span>
                    </div>
                    <h1 class="mt-3 text-display-lg">{{ $item->title }}</h1>
                    <p class="mt-3 max-w-prose text-lg leading-8 text-ink-700">{{ $item->summary }}</p>
                </div>
            </header>

            {{-- Key facts --}}
            <dl class="mt-6 grid gap-3 sm:grid-cols-2" data-reveal style="--d: 80ms">
                @foreach ($facts as [$label, $value, $icon])
                    <div class="panel tile flex items-center gap-4 p-4">
                        <span class="tile-icon flex size-11 shrink-0 items-center justify-center rounded-panel bg-brand-50 text-brand-600"><x-ui.icon :name="$icon" class="size-5" /></span>
                        <div class="min-w-0"><dt class="text-[11px] font-medium uppercase tracking-wide text-ink-500">{{ $label }}</dt><dd class="truncate font-display text-lg font-semibold text-ink-900">{{ $value }}</dd></div>
                    </div>
                @endforeach
            </dl>

            <section class="panel mt-6 p-6" data-reveal style="--d: 120ms" aria-labelledby="about-opp">
                <h2 id="about-opp" class="text-display-sm">About this opportunity</h2>
                <div class="mt-3 max-w-prose whitespace-pre-line leading-7 text-ink-800">{{ $item->body }}</div>
            </section>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start" data-reveal style="--d: 160ms">
            <div class="search-card">
                <h2 class="text-display-sm">Enquire about this opportunity</h2>
                <p class="mt-1 text-sm text-ink-600">Tell us who you are and we will pass your details on.</p>
                <div class="mt-4"><x-flash /><x-lead-form :action="url('enquiry-store')" type="opportunity" :id="$item->id" button="Send enquiry" /></div>
            </div>
            <div class="flex gap-2" x-data="{ copied: false }">
                <button type="button" class="btn btn-secondary btn-sm flex-1" @click="navigator.share ? navigator.share({ title: @js($item->title), url: location.href }) : (navigator.clipboard.writeText(location.href), copied = true, setTimeout(() => copied = false, 2000))"><span x-text="copied ? 'Link copied' : 'Share'">Share</span></button>
                <x-ui.button variant="secondary" size="sm" :href="url('opportunities')" class="flex-1"><x-ui.icon name="chevron-left" class="size-4" />All opportunities</x-ui.button>
            </div>
        </aside>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-14" aria-labelledby="more-opp">
            <x-ui.section-header title="More opportunities" id="more-opp" />
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $o)
                    <x-ui.opportunity-card :opportunity="$o" :index="$loop->index" />
                @endforeach
            </div>
        </section>
    @endif
</x-public-layout>
