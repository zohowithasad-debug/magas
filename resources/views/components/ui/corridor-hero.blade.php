@props(['icon', 'from' => ['Mumbai', 'Delhi', 'Surat'], 'to' => ['Dubai', 'Abu Dhabi', 'Riyadh']])
{{-- The India to GCC corridor, with the slide's topic travelling along it. --}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-3 text-sm font-medium text-ink-700']) }} aria-hidden="true">
    <ul class="text-end leading-6">@foreach ($from as $c)<li>{{ $c }}</li>@endforeach</ul>
    <div class="relative h-16 min-w-20 flex-1">
        <div class="corridor-line absolute inset-x-0 top-1/2"></div>
        <span class="absolute start-0 top-1/2 size-3 -translate-y-1/2 rounded-full bg-ink-900"></span>
        <span class="pulse-ring absolute start-1/2 top-1/2 flex size-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-gradient-to-br from-ink-700 to-ink-950 text-white shadow-stamp-brand ring-4 ring-white/70"><x-ui.icon :name="$icon" class="size-7" /></span>
        <span class="absolute end-0 top-1/2 size-3 -translate-y-1/2 rounded-full bg-ink-900"></span>
    </div>
    <ul class="leading-6">@foreach ($to as $c)<li>{{ $c }}</li>@endforeach</ul>
</div>
