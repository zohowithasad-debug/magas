@props(['opportunity', 'index' => 0])
@php
    // 40000 -> "40k", 1200000 -> "1.2M"
    $compact = fn ($n) => $n >= 1000000 ? rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.').'M' : round($n / 1000).'k';
    $hasRange = $opportunity->investment_min && $opportunity->investment_max;
    $initials = collect(preg_split('/[\s,&]+/', trim($opportunity->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tone = 'opp-tone-'.(crc32($opportunity->title) % 4);
    $isNew = $opportunity->created_at?->gt(now()->subDays(14));
@endphp
{{-- The wrapper carries the scroll-in motion so the card's own hover transition stays fast. --}}
<div data-reveal style="--d: {{ min($index, 8) * 50 }}ms" class="h-full">
    <a href="{{ url('opportunities/'.$opportunity->slug) }}" class="opp-card panel panel-lift group flex h-full flex-col overflow-hidden !p-0">
        <div class="relative">
        <div class="opp-cover {{ $tone }}">
            <div class="relative z-10 flex items-start justify-between gap-2 p-3">
                @if ($isNew)<span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 shadow-sm">New</span>@else<span></span>@endif
                @if ($opportunity->country)<span class="inline-flex items-center gap-1 rounded-full border border-white/25 bg-white/15 px-2.5 py-0.5 text-[11px] font-medium text-white backdrop-blur-md"><x-ui.icon name="pin" class="size-3" />{{ $opportunity->country->name }}</span>@endif
            </div>
        </div>
        <span aria-hidden="true" class="opp-mark absolute bottom-0 start-4 z-20 flex size-14 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white font-display text-xl font-bold text-ink-900 shadow-[0_14px_28px_-12px_rgb(22_29_69/0.6)]">{{ $initials }}</span>
        </div>

        <div class="flex flex-1 flex-col px-4 pb-4 pt-9">
            <h3 class="line-clamp-2 font-display text-display-sm text-ink-900 transition-colors duration-200 group-hover:text-brand-700">{{ $opportunity->title }}</h3>
            <p class="mt-1.5 flex flex-wrap items-center gap-1.5"><x-ui.badge>{{ $opportunity->industry?->name ?? 'General' }}</x-ui.badge></p>
            <p class="mt-3 line-clamp-2 text-sm leading-6 text-ink-700">{{ $opportunity->summary }}</p>

            <div class="mt-4 flex items-center justify-between gap-3 rounded-control border border-ink-100 bg-ink-50/70 px-3 py-2">
                <span class="text-[11px] font-medium uppercase tracking-wide text-ink-500">Investment</span>
                @if ($hasRange)<span class="font-display text-base font-semibold text-ink-900">{{ $compact($opportunity->investment_min) }} <span class="text-ink-400">to</span> {{ $compact($opportunity->investment_max) }}</span>
                @else<span class="text-sm text-ink-500">Not stated</span>@endif
            </div>

            <p class="meta-row !mt-4">
                <span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($opportunity->views) }} views</span>
                <span class="inline-flex items-center gap-1 font-semibold text-brand-700">View details<x-ui.icon name="arrow-right" class="size-3.5 transition-transform duration-200 ease-out-strong group-hover:translate-x-1" /></span>
            </p>
        </div>
    </a>
</div>
