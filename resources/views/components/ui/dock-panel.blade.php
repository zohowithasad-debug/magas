@props(['id', 'title', 'icon', 'tone' => 'outlined', 'openOnLoad' => false])
@php
    $chrome = $tone === 'tinted' ? 'bg-ink-50' : 'border border-ink-200 bg-white';
@endphp
{{-- A side panel. On wide screens it is a round floating icon that opens the panel beside it on hover, click or focus;
     below that it is an ordinary panel stacked on the page and always open. Without JavaScript the content is simply visible. --}}
<section aria-labelledby="{{ $id }}-title"
         x-data="{ wide: false, hover: false, pinned: {{ $openOnLoad ? 'true' : 'false' }}, get open() { return ! this.wide || this.hover || this.pinned },
                   init() { const mq = window.matchMedia('(min-width: 1280px)'); this.wide = mq.matches; mq.addEventListener('change', (e) => { this.wide = e.matches }); @if ($openOnLoad) setTimeout(() => { this.pinned = false }, 7000); @endif } }"
         @mouseenter="hover = true" @mouseleave="hover = false" @focusin="pinned = true"
         @focusout="if (! $el.contains($event.relatedTarget)) pinned = false"
         @keydown.escape="pinned = false; hover = false"
         {{ $attributes->merge(['class' => 'rounded-panel p-5 '.$chrome.' xl:relative xl:rounded-none xl:border-0 xl:bg-transparent xl:p-0']) }}>
    <h2 id="{{ $id }}-title" class="font-display text-display-sm">
        <button type="button" @click="pinned = ! pinned" :aria-expanded="open ? 'true' : 'false'" aria-controls="{{ $id }}-body"
                class="flex w-full items-center gap-2 text-start xl:size-12 xl:justify-center xl:rounded-full xl:border xl:border-ink-200 xl:bg-white xl:shadow-stamp xl:transition-transform xl:duration-150 xl:ease-out-strong xl:hover:scale-105 xl:hover:border-brand-500">
            <x-ui.icon :name="$icon" class="hidden size-5 text-brand-700 xl:block" />
            <span class="xl:sr-only">{{ $title }}</span>
        </button>
    </h2>
    <div id="{{ $id }}-body"
         class="xl:absolute xl:start-full xl:top-0 xl:z-50 xl:w-[19.5rem] xl:ps-3 xl:transition-[opacity,transform] xl:duration-200 xl:ease-out-strong"
         :class="open ? 'xl:visible xl:translate-x-0 xl:opacity-100' : 'xl:invisible xl:-translate-x-2 xl:opacity-0'">
        <div :inert="! open" class="xl:max-h-[calc(100vh-6rem)] xl:overflow-y-auto xl:rounded-panel xl:border xl:border-ink-200 xl:bg-white xl:p-5 xl:shadow-stamp">
            <p class="mb-2 hidden font-display text-display-sm text-ink-900 xl:block" aria-hidden="true">{{ $title }}</p>
            {{ $slot }}
        </div>
    </div>
</section>
