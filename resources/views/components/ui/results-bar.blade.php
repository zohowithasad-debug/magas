@props(['paginator', 'sorts', 'sort'])
{{-- "Showing 1-12 of 24" plus a sort control that keeps the current filters. --}}
<div id="results" class="mt-6 flex scroll-mt-24 flex-wrap items-center justify-between gap-3 rounded-control border border-white/80 bg-white/70 px-4 py-2.5 shadow-[0_10px_30px_-20px_rgb(22_29_69/0.4)] backdrop-blur">
    <p class="text-sm text-ink-700" aria-live="polite">
        @if ($paginator->total())Showing <strong>{{ number_format($paginator->firstItem()) }}&ndash;{{ number_format($paginator->lastItem()) }}</strong> of <strong>{{ number_format($paginator->total()) }}</strong> {{ \Illuminate\Support\Str::plural('result', $paginator->total()) }}
        @else No results @endif
    </p>
    <div class="flex flex-wrap items-center gap-2">
        <form method="get" action="{{ url()->current() }}#results" class="flex items-center gap-2">
            @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
            <label for="sort" class="text-sm text-ink-600">Sort by</label>
            <select id="sort" name="sort" class="field !w-44 !py-1.5 !pe-9 text-sm" onchange="this.form.submit()">
                @foreach ($sorts as $value => $label)<option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>@endforeach
            </select>
            <noscript><button class="btn btn-secondary btn-sm">Apply</button></noscript>
        </form>
        {{ $slot }}
    </div>
</div>
