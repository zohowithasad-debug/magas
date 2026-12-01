@props(['page'])
{{-- Intro block at the top of every listing page. Compact, so results start near the top. --}}
<section {{ $attributes->merge(['class' => 'grid items-center gap-5 hero-surface rounded-panel border border-ink-200 p-5 sm:p-6 md:grid-cols-6']) }} x-data="{ more: false }">
    <div class="md:col-span-5">
        <h1 class="text-display-lg">{{ $page['title'] }}</h1>
        @if (! empty($page['subtitle']))<p class="mt-1.5 font-display text-display-sm text-ink-700">{{ $page['subtitle'] }}</p>@endif
        @if (! empty($page['paras'][0]))
            <p class="mt-3 max-w-prose leading-7 text-ink-800" :class="more ? '' : 'line-clamp-2'">{{ $page['paras'][0] }}</p>
            <button type="button" class="mt-1 text-sm font-semibold text-brand-700 underline" @click="more = ! more" :aria-expanded="more"><span x-text="more ? 'Show less' : 'Read more'">Read more</span></button>
        @endif
    </div>
    <div class="hidden justify-self-end md:block"><span class="flex size-20 items-center justify-center rounded-panel bg-gradient-to-br from-ink-700 to-ink-950 text-white shadow-stamp-brand ring-1 ring-white/20"><x-ui.icon :name="$page['icon']" class="size-10" /></span></div>
</section>
