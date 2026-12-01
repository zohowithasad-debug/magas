@props(['days', 'max', 'unit' => 'enquiry'])
{{-- Histogram drawn with plain markup. Hover or keyboard focus on a bar shows its value. --}}
<div {{ $attributes }}>
    <div class="flex h-44 items-end gap-1.5 sm:gap-2" aria-hidden="true">
        @foreach ($days as $i => $d)
            @php $pct = $d['count'] === 0 ? 3 : max(8, round($d['count'] / $max * 100)); @endphp
            <div class="group relative flex h-full flex-1 flex-col justify-end" tabindex="0">
                <div class="w-full rounded-t-md transition-colors duration-150 {{ $d['count'] ? 'bg-ink-900 group-hover:bg-brand-500 group-focus-visible:bg-brand-500' : 'bg-ink-100' }}" style="height: {{ $pct }}%"></div>
                @php
                    // Bars near either edge anchor their tooltip to that edge, so it can never hang outside the chart or the screen.
                    $anchor = $i < 3 ? 'start-0' : ($i >= count($days) - 3 ? 'end-0' : 'start-1/2 -translate-x-1/2');
                @endphp
                <div class="pointer-events-none absolute bottom-full {{ $anchor }} z-10 mb-2 whitespace-nowrap rounded-control bg-ink-900 px-2.5 py-1.5 text-xs text-white opacity-0 transition-opacity duration-100 group-focus-visible:opacity-100 [@media(hover:hover)]:group-hover:opacity-100">
                    <span class="font-semibold tabular-nums">{{ $d['count'] }}</span> {{ \Illuminate\Support\Str::plural($unit, $d['count']) }}<span class="text-ink-300">, {{ $d['label'] }}</span>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-2 flex justify-between text-[11px] text-ink-500" aria-hidden="true"><span>{{ $days[0]['label'] }}</span><span>{{ $days[count($days) - 1]['label'] }}</span></div>
    {{-- The same numbers as text, for screen readers --}}
    <table class="sr-only"><caption>{{ \Illuminate\Support\Str::plural(ucfirst($unit)) }} per day, last {{ count($days) }} days</caption>
        <thead><tr><th>Date</th><th>Count</th></tr></thead>
        <tbody>@foreach ($days as $d)<tr><td>{{ $d['label'] }}</td><td>{{ $d['count'] }}</td></tr>@endforeach</tbody>
    </table>
</div>
