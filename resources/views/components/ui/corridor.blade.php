@props(['from' => ['Mumbai', 'Delhi', 'Surat'], 'to' => ['Dubai', 'Abu Dhabi', 'Riyadh']])
<div {{ $attributes->merge(['class' => 'flex items-center gap-4 text-sm font-medium text-ink-700']) }} aria-label="Business corridor between India and the GCC">
    <ul class="text-end leading-6">@foreach ($from as $c)<li>{{ $c }}</li>@endforeach</ul>
    <div class="relative flex-1 min-w-16" aria-hidden="true">
        <div class="absolute inset-x-0 top-1/2 border-t-2 border-dashed border-ink-300"></div>
        <span class="absolute start-0 top-1/2 size-3 -translate-y-1/2 rounded-full bg-ink-900"></span>
        <span class="absolute start-1/2 top-1/2 size-4 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-500 ring-4 ring-paper"></span>
        <span class="absolute end-0 top-1/2 size-3 -translate-y-1/2 rounded-full bg-ink-900"></span>
    </div>
    <ul class="leading-6">@foreach ($to as $c)<li>{{ $c }}</li>@endforeach</ul>
</div>
