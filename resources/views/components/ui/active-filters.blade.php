@props(['filters'])
{{-- One chip per applied filter. Each chip links to the same page without that filter. --}}
@if ($filters)
    <ul class="mt-4 flex flex-wrap items-center gap-2" aria-label="Active filters">
        @foreach ($filters as [$label, $removeUrl])
            <li><a href="{{ $removeUrl }}#results" class="inline-flex items-center gap-1.5 rounded-full border border-ink-300 bg-paper-raised py-1 ps-3 pe-2 text-sm text-ink-800 transition-colors hover:border-ink-900" aria-label="Remove filter: {{ $label }}">{{ $label }}<svg class="size-3.5 text-ink-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a></li>
        @endforeach
        <li><a href="{{ url()->current() }}#results" class="px-2 text-sm font-medium text-brand-700 underline">Clear all</a></li>
    </ul>
@endif
