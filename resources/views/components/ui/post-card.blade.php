@props(['post', 'index' => 0])
@php
    $initials = collect(preg_split('/[\s,&]+/', trim($post->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tone = 'opp-tone-'.(crc32($post->title) % 4);
    $minutes = max(1, (int) ceil(str_word_count(strip_tags((string) $post->body)) / 200));
@endphp
<div data-reveal style="--d: {{ min($index, 8) * 50 }}ms" class="h-full">
    <a href="{{ url('blog/'.$post->slug) }}" class="opp-card panel panel-lift group flex h-full flex-col overflow-hidden !p-0">
        <div class="relative">
            <div class="opp-cover {{ $tone }} !h-24">
                <div class="relative z-10 flex items-start justify-between gap-2 p-3">
                    <span class="rounded-full border border-white/25 bg-white/15 px-2.5 py-0.5 text-[11px] font-medium text-white backdrop-blur-md">{{ $minutes }} min read</span>
                </div>
            </div>
            <span aria-hidden="true" class="opp-mark absolute bottom-0 start-4 z-20 flex size-12 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white font-display text-lg font-bold text-ink-900 shadow-[0_12px_24px_-12px_rgb(22_29_69/0.6)]">{{ $initials }}</span>
        </div>
        <div class="flex flex-1 flex-col px-4 pb-4 pt-8">
            <p class="text-xs text-ink-500">{{ $post->published_at?->format('j M Y') }}</p>
            <h3 class="mt-1 line-clamp-2 font-display text-display-sm text-ink-900 transition-colors duration-200 group-hover:text-brand-700">{{ $post->title }}</h3>
            <p class="mt-2 line-clamp-3 text-sm leading-6 text-ink-700">{{ $post->excerpt }}</p>
            <p class="meta-row !mt-4"><span class="text-ink-500">{{ $post->category?->name }}</span><span class="ms-auto inline-flex items-center gap-1 font-semibold text-brand-700">Read more<x-ui.icon name="arrow-right" class="size-3.5 transition-transform duration-200 ease-out-strong group-hover:translate-x-1" /></span></p>
        </div>
    </a>
</div>
