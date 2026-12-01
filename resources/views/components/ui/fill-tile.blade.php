@props(['count', 'perRow' => 3, 'title', 'text', 'href', 'button', 'icon' => 'megaphone'])
@php
    // The classes are written out in full so Tailwind keeps them. They span the empty cells in the last row.
    $spans = [4 => [1 => 'lg:col-span-3', 2 => 'lg:col-span-2', 3 => 'lg:col-span-1'], 3 => [1 => 'lg:col-span-2', 2 => 'lg:col-span-1']];
    $span = $spans[$perRow][$count % $perRow] ?? null;
    $fillsTwoColumns = $count % 2 !== 0;
@endphp
@if ($count > 0 && ($span || $fillsTwoColumns))
    <div class="hidden {{ $fillsTwoColumns ? 'sm:block' : '' }} {{ $span ? 'lg:block '.$span : 'lg:hidden' }}" data-reveal>
        <div class="band-dark flex h-full min-h-56 flex-col items-start justify-center gap-4 rounded-panel p-7 text-white">
            <span class="flex size-12 items-center justify-center rounded-panel border border-white/20 bg-white/10 backdrop-blur"><x-ui.icon :name="$icon" class="size-6" /></span>
            <h3 class="font-display text-display-md !text-white">{{ $title }}</h3>
            <p class="max-w-prose text-sm leading-6 text-ink-200">{{ $text }}</p>
            <x-ui.button :href="$href">{{ $button }}<x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
        </div>
    </div>
@endif
