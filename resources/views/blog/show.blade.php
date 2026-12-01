@php
    $initials = collect(preg_split('/[\s,&]+/', trim($post->title)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tone = 'opp-tone-'.(crc32($post->title) % 4);
    $minutes = max(1, (int) ceil(str_word_count(strip_tags((string) $post->body)) / 200));
    $isWhitepaper = $post->kind === 'whitepaper';
    $sectionPath = $isWhitepaper ? 'whitepaper-and-pr' : 'blog';
    $sectionName = $isWhitepaper ? 'Whitepapers and PR' : 'Blogs';
@endphp
<x-public-layout :title="$post->title" :description="$post->excerpt">
    <x-ui.breadcrumb :items="[['Home', url('/')], [$sectionName, url($sectionPath)], [\Illuminate\Support\Str::limit($post->title, 40), null]]" />

    <div class="grid gap-8 lg:grid-cols-3">
        <article class="min-w-0 lg:col-span-2">
            <header class="panel overflow-hidden !p-0">
                <div class="relative">
                    <div class="opp-cover {{ $tone }} !h-32 sm:!h-40">
                        <div class="relative z-10 flex items-start justify-between gap-2 p-4">
                            <span class="rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-medium text-white backdrop-blur-md">{{ $minutes }} min read</span>
                            @if ($post->category)<span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-brand-700 shadow-sm">{{ $post->category->name }}</span>@endif
                        </div>
                    </div>
                    <span aria-hidden="true" class="opp-mark absolute bottom-0 start-6 z-20 flex size-16 translate-y-1/2 items-center justify-center rounded-panel border border-white/60 bg-white font-display text-2xl font-bold text-ink-900 shadow-[0_16px_30px_-14px_rgb(22_29_69/0.65)]">{{ $initials }}</span>
                </div>
                <div class="px-6 pb-6 pt-12">
                    <p class="text-sm text-ink-500">{{ $post->published_at?->format('j F Y') }}</p>
                    <h1 class="mt-1 text-display-lg">{{ $post->title }}</h1>
                    @if ($post->excerpt)<p class="mt-3 max-w-prose text-lg leading-8 text-ink-700">{{ $post->excerpt }}</p>@endif
                </div>
            </header>
            <div class="panel mt-6 p-6 sm:p-8">
                <div class="max-w-prose whitespace-pre-line text-[1.0625rem] leading-8 text-ink-800">{{ $post->body }}</div>
            </div>
        </article>

        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
            <div class="search-card" x-data="{ copied: false }">
                <h2 class="text-display-sm">Share this {{ $isWhitepaper ? 'publication' : 'post' }}</h2>
                <p class="mt-1 text-sm text-ink-600">Send it to a colleague or save the link.</p>
                <button type="button" class="btn btn-secondary mt-4 w-full" @click="navigator.share ? navigator.share({ title: @js($post->title), url: location.href }) : (navigator.clipboard.writeText(location.href), copied = true, setTimeout(() => copied = false, 2000))"><span x-text="copied ? 'Link copied' : 'Share'">Share</span></button>
            </div>
            @if ($related->isNotEmpty())
                <div>
                    <h2 class="text-display-sm">More in {{ $sectionName }}</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach ($related as $r)
                            <li><x-ui.card :href="url('blog/'.$r->slug)" lift class="!p-4">
                                <p class="text-xs text-ink-500">{{ $r->published_at?->format('j M Y') }}</p>
                                <p class="mt-0.5 line-clamp-2 font-display text-display-sm">{{ $r->title }}</p>
                            </x-ui.card></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <x-ui.button variant="secondary" :href="url($sectionPath)" class="w-full"><x-ui.icon name="chevron-left" class="size-4" />All {{ strtolower($sectionName) }}</x-ui.button>
        </aside>
    </div>
</x-public-layout>
