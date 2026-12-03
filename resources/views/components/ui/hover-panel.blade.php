@props(['id', 'title'])
{{-- A side panel that shows only its title on wide screens and opens on hover, on click or when something inside has focus.
     On phones and tablets it is always open. Without JavaScript the content is simply visible. --}}
<section aria-labelledby="{{ $id }}-title"
         x-data="{ wide: false, hover: false, pinned: false, get open() { return ! this.wide || this.hover || this.pinned },
                   init() { const mq = window.matchMedia('(min-width: 1280px)'); this.wide = mq.matches; mq.addEventListener('change', (e) => { this.wide = e.matches }) } }"
         @mouseenter="hover = true" @mouseleave="hover = false" @focusin="pinned = true"
         @focusout="if (! $el.contains($event.relatedTarget)) pinned = false"
         {{ $attributes->merge(['class' => 'rounded-panel p-5 transition-shadow duration-200 ease-out-strong xl:hover:shadow-stamp']) }}>
    <h2 id="{{ $id }}-title" class="font-display text-display-sm">
        <button type="button" @click="pinned = ! pinned" :aria-expanded="open ? 'true' : 'false'" aria-controls="{{ $id }}-body" class="flex w-full items-center justify-between gap-2 text-start">
            <span>{{ $title }}</span>
            <x-ui.icon name="chevron-down" x-show="wide" x-cloak class="size-4 shrink-0 text-ink-500 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
        </button>
    </h2>
    <div id="{{ $id }}-body" class="grid transition-[grid-template-rows,opacity] duration-200 ease-out-strong" :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
        <div class="min-h-0 overflow-hidden" :inert="! open">
            {{ $slot }}
        </div>
    </div>
</section>
