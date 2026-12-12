@props(['posts', 'label'])
{{-- A sideways row of Service Media Activity cards, all the same size. Images and videos open the full-screen viewer; articles go to the listing page.
     Arrows appear on wider screens; on phones the row swipes. --}}
<div class="relative" x-data="{ atStart: true, atEnd: false, sync() { const r = this.$refs.row; this.atStart = r.scrollLeft <= 4; this.atEnd = r.scrollLeft + r.clientWidth >= r.scrollWidth - 4 }, init() { this.$nextTick(() => this.sync()) } }">
    <button type="button" class="nav-arrow absolute start-0 top-1/3 z-10 hidden size-10 -translate-x-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp-brand transition-[transform,opacity] duration-150 ease-out-strong active:scale-95 disabled:pointer-events-none disabled:opacity-0 sm:flex" @click="$refs.row.scrollBy({left: -($refs.row.clientWidth * 0.8), behavior: 'smooth'})" :disabled="atStart" aria-label="Scroll left"><x-ui.icon name="chevron-left" class="size-5" /></button>
    <button type="button" class="nav-arrow absolute end-0 top-1/3 z-10 hidden size-10 translate-x-1/2 items-center justify-center rounded-full bg-paper-raised text-ink-900 shadow-stamp-brand transition-[transform,opacity] duration-150 ease-out-strong active:scale-95 disabled:pointer-events-none disabled:opacity-0 sm:flex" @click="$refs.row.scrollBy({left: $refs.row.clientWidth * 0.8, behavior: 'smooth'})" :disabled="atEnd" aria-label="Scroll right"><x-ui.icon name="chevron-right" class="size-5" /></button>

    <ul x-ref="row" @scroll.passive="sync()" class="-mx-1 flex snap-x snap-mandatory gap-4 relative overflow-x-auto px-1 pb-3 pt-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" tabindex="0" aria-label="{{ $label }}">
        @foreach ($posts as $post)
            @php
                $article = $post->type === 'article';
                $typeIcon = ['video' => 'play', 'image' => 'layout', 'article' => 'file'][$post->type] ?? 'file';
            @endphp
            <li class="w-[15.5rem] shrink-0 snap-start sm:w-64">
                <a href="{{ $post->ad->url() }}#updates" @unless ($article) @click="if (! $event.metaKey && ! $event.ctrlKey && ! $event.shiftKey) { $event.preventDefault(); $dispatch('open-reel', @js(route('reels.show', $post))) }" x-data @endunless
                   class="group flex h-full flex-col overflow-hidden rounded-panel border border-ink-200 bg-paper-raised no-underline transition-[transform,box-shadow] duration-200 ease-out-strong hover:-translate-y-1 hover:shadow-stamp focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 active:scale-[0.99]">
                    <span class="relative block aspect-[4/5] overflow-hidden bg-ink-900 text-white">
                        @if ($post->coverUrl())
                            <img src="{{ $post->coverUrl() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition-transform duration-300 ease-out-strong group-hover:scale-105">
                        @else
                            <span class="absolute inset-0 flex flex-col justify-center bg-gradient-to-br from-ink-900 to-brand-700 p-5">
                                <x-ui.icon name="file" class="size-7 text-white/60" />
                                <span class="mt-3 line-clamp-6 whitespace-pre-line break-words text-sm leading-6 text-white/90">{{ $post->body }}</span>
                            </span>
                        @endif
                        <span class="absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-black/45 to-transparent" aria-hidden="true"></span>
                        <span class="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-1 text-[0.68rem] font-bold uppercase tracking-wide text-ink-900 shadow-sm backdrop-blur"><x-ui.icon :name="$typeIcon" class="size-3" />{{ $post->typeLabel() }}</span>
                        @if ($post->hasVideo())
                            <span class="absolute inset-0 m-auto flex size-14 items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-sm transition-transform duration-200 ease-out-strong group-hover:scale-110"><x-ui.icon name="play" class="size-6" /><span class="sr-only">Play video</span></span>
                        @endif
                    </span>
                    <span class="flex flex-1 flex-col gap-2 p-4">
                        <span class="line-clamp-2 min-h-[2.75rem] break-words font-display text-[0.95rem] font-semibold leading-snug text-ink-900">{{ $post->headline() }}</span>
                        <span class="mt-auto flex items-center gap-2 border-t border-ink-100 pt-3">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($post->ad->title, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-brand-700">{{ $post->ad->title }}</span>
                            <span class="shrink-0 text-xs text-ink-500">{{ $post->published_at->diffForHumans(null, true, true) }}</span>
                        </span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
