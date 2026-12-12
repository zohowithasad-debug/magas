@props(['posts', 'label'])
{{-- A sideways row of Service Media Activity cards. Images and videos open the full-screen viewer; articles go to the listing page. --}}
<ul class="flex snap-x gap-4 relative overflow-x-auto pb-2 [scrollbar-width:thin]" tabindex="0" aria-label="{{ $label }}">
    @foreach ($posts as $post)
        @php $article = $post->type === 'article'; @endphp
        <li class="{{ $post->isVertical() ? 'w-52' : 'w-64' }} shrink-0 snap-start">
            <a href="{{ $post->ad->url() }}#updates" @unless ($article) @click="if (! $event.metaKey && ! $event.ctrlKey && ! $event.shiftKey) { $event.preventDefault(); $dispatch('open-reel', @js(route('reels.show', $post))) }" x-data @endunless class="flex h-full flex-col overflow-hidden rounded-panel border border-ink-200 bg-paper-raised transition-[transform,box-shadow] duration-200 ease-out-strong hover:-translate-y-1 hover:shadow-stamp active:scale-[0.99]">
                <span class="relative flex {{ $post->isVertical() ? 'aspect-[9/16]' : 'aspect-video' }} items-center justify-center bg-ink-900 text-white">
                    @if ($post->coverUrl())<img src="{{ $post->coverUrl() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">@endif
                    @if ($article)<x-ui.icon name="file" class="relative size-9 text-white/70" />@endif
                    @if ($post->hasVideo())<span class="relative flex size-11 items-center justify-center rounded-full bg-black/60"><x-ui.icon name="play" class="size-5" /><span class="sr-only">Video</span></span>@endif
                </span>
                <span class="flex flex-1 flex-col p-3">
                    <span class="text-[0.65rem] font-semibold uppercase tracking-wider text-ink-500">{{ $post->typeLabel() }}</span>
                    <span class="truncate font-display text-sm font-semibold text-brand-700">{{ $post->ad->title }}</span>
                    <span class="mt-1 line-clamp-2 break-words text-sm text-ink-700">{{ $post->headline() }}</span>
                    <span class="mt-auto pt-2 text-xs text-ink-500">{{ $post->published_at->diffForHumans() }}</span>
                </span>
            </a>
        </li>
    @endforeach
</ul>
