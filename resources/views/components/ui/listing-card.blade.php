@props(['ad', 'index' => 0])
@php
    $place = collect([$ad->city?->name ?? $ad->state?->name, $ad->country->name])->filter()->implode(', ');
    $isPro = in_array($ad->type, ['pro_standard', 'pro_premium']);
@endphp
@if ($isPro)
    <x-ui.card :href="$ad->url()" lift class="flex items-center gap-4 !p-4">
        <x-ui.ad-photo :ad="$ad" class="size-16 text-xl !rounded-full" />
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-1.5 font-display text-display-sm"><span class="truncate" title="{{ $ad->title }}">{{ $ad->title }}</span>@if ($ad->type === 'pro_premium')<x-ui.icon name="award" class="size-4 shrink-0 text-brand-600" aria-label="Premium" />@endif</p>
            <p class="truncate text-sm font-medium text-brand-700">{{ $ad->category?->name ?? 'Others' }}</p>
            <x-ui.stars :ad="$ad" class="mt-0.5 flex" />
            <p class="mt-0.5 flex items-center justify-between text-xs text-ink-600"><span class="truncate">{{ $place }}</span><span class="ms-2 flex shrink-0 items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span></p>
            <x-ui.updated-at :at="$ad->updated_at" class="mt-0.5 block" />
        </div>
    </x-ui.card>
@elseif ($ad->type === 'sme')
    @php
        $initials = collect(preg_split('/[\s,&]+/', trim($ad->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $tone = 'opp-tone-'.(crc32($ad->title) % 4);
    @endphp
    <div data-reveal style="--d: {{ min($index, 8) * 40 }}ms" class="h-full">
        <a href="{{ $ad->url() }}" class="opp-card panel panel-lift group flex h-full flex-col overflow-hidden !p-0">
            <div class="relative">
                <div class="opp-cover {{ $tone }} !h-24">
                    @if ($url = $ad->imageUrl())<img src="{{ $url }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 z-0 size-full object-cover">@endif
                    <div class="relative z-10 flex items-start justify-between gap-2 p-2.5">
                        @if ($ad->is_featured)<span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 shadow-sm">Featured</span>@else<span></span>@endif
                    </div>
                </div>
                <span aria-hidden="true" class="opp-mark absolute bottom-0 start-4 z-20 flex size-12 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white font-display text-lg font-bold text-ink-900 shadow-[0_12px_24px_-12px_rgb(22_29_69/0.6)]">{{ $initials }}</span>
            </div>
            <div class="flex flex-1 flex-col px-4 pb-4 pt-8">
                <h3 class="line-clamp-2 font-display text-display-sm text-ink-900 transition-colors duration-200 group-hover:text-brand-700">{{ $ad->title }}</h3>
                <ul class="mt-2.5 space-y-1.5 text-xs text-ink-600">
                    <li class="flex items-center gap-2"><x-ui.icon name="briefcase" class="size-3.5 shrink-0 text-brand-600" /><span class="truncate"><span class="sr-only">Industry: </span>{{ $ad->industry?->name ?? 'General' }}</span></li>
                    <li class="flex items-center gap-2"><x-ui.icon name="box" class="size-3.5 shrink-0 text-brand-600" /><span class="truncate"><span class="sr-only">Service type: </span>{{ $ad->category?->name ?? 'Others' }}</span></li>
                </ul>
                <x-ui.stars :ad="$ad" class="mt-2 flex" />
                <x-ui.updated-at :at="$ad->updated_at" class="mt-1.5 block" />
                <p class="meta-row !mt-4"><span class="flex min-w-0 items-center gap-1"><x-ui.icon name="pin" class="size-3.5 shrink-0" /><span class="truncate">{{ $place }}</span></span><span class="ms-2 flex shrink-0 items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span></p>
            </div>
        </a>
    </div>
@else
    <x-ui.card :href="$ad->url()" lift class="flex h-full flex-col">
        {{-- Tags are solid and uppercase so a visitor can tell featured, classified and job posts apart at a glance. --}}
        @php $tagBase = 'inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-bold uppercase tracking-wide'; @endphp
        <div class="flex flex-wrap items-center gap-2">
            @if ($ad->is_featured)<span class="{{ $tagBase }} bg-brand-600 text-white shadow-sm"><x-ui.icon name="award" class="size-3.5" />Featured</span>@endif
            <span class="{{ $tagBase }} {{ $ad->type === 'job' ? 'bg-verified text-white' : 'bg-ink-900 text-white' }}">{{ $ad->typeLabel() }}</span>
        </div>
        <h3 class="mt-2 font-display text-display-sm">{{ $ad->title }}</h3>
        <p class="mt-2 line-clamp-3 text-sm text-ink-700">{{ $ad->description }}</p>
        <x-ui.updated-at :at="$ad->updated_at" class="mt-2 block" />
        <p class="meta-row"><span class="flex items-center gap-1"><x-ui.icon name="pin" class="size-3.5" />{{ $place }}</span>@if ($ad->type === 'job')<span class="font-semibold text-brand-700">Apply now</span>@else<span class="flex items-center gap-1 text-ink-500"><x-ui.icon name="eye" class="size-3.5" />{{ number_format($ad->views) }}</span>@endif</p>
    </x-ui.card>
@endif
