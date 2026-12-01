@props(['title', 'lead' => null, 'icon' => null])
{{-- Intro block for pages without a listing hero: aurora background, grid, optional icon chip. --}}
<header {{ $attributes->merge(['class' => 'hero-surface mb-8 grid items-center gap-5 rounded-panel border border-ink-200 p-6 sm:p-8 md:grid-cols-6']) }}>
    <div class="md:col-span-5">
        <h1 class="text-display-lg">{{ $title }}</h1>
        <span class="mt-3 block h-1 w-14 rounded-full bg-brand-500" aria-hidden="true"></span>
        @if ($lead)<p class="mt-4 max-w-prose text-lg text-ink-700">{{ $lead }}</p>@endif
        @if (trim($slot))<div class="mt-4">{{ $slot }}</div>@endif
    </div>
    @if ($icon)<div class="hidden justify-self-end md:block"><span class="flex size-20 items-center justify-center rounded-panel bg-gradient-to-br from-ink-700 to-ink-950 text-white shadow-stamp-brand ring-1 ring-white/20"><x-ui.icon :name="$icon" class="size-10" /></span></div>@endif
</header>
