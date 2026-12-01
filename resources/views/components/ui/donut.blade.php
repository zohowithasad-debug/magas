@props(['parts', 'total', 'label' => 'Total'])
{{-- parts: [[label, value, stroke class, background class], ...]. Both classes are written out in full by the caller so Tailwind can see them. Drawn as SVG circle arcs; the circle's length is 100 so values map to percentages. --}}
@php $offset = 0; @endphp
<div {{ $attributes->merge(['class' => 'flex items-center gap-6']) }}>
    <div class="relative size-32 shrink-0">
        <svg viewBox="0 0 36 36" class="size-full -rotate-90" role="img" aria-label="{{ collect($parts)->map(fn ($p) => $p[0].': '.$p[1])->implode(', ') }}">
            <circle cx="18" cy="18" r="15.9155" fill="none" class="stroke-ink-100" stroke-width="4.2"/>
            @if ($total > 0)
                @foreach ($parts as [$name, $value, $colour, $dot])
                    @if ($value > 0)
                        @php $len = $value / $total * 100; @endphp
                        <circle cx="18" cy="18" r="15.9155" fill="none" class="{{ $colour }}" stroke-width="4.2" stroke-dasharray="{{ max(0, $len - 0.8) }} {{ 100 - max(0, $len - 0.8) }}" stroke-dashoffset="{{ -$offset }}"/>
                        @php $offset += $len; @endphp
                    @endif
                @endforeach
            @endif
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="font-display text-display-lg tabular-nums leading-none">{{ $total }}</span><span class="text-[11px] text-ink-500">{{ $label }}</span></div>
    </div>
    <ul class="space-y-2 text-sm">
        @foreach ($parts as [$name, $value, $colour, $dot])
            <li class="flex items-center gap-2.5"><span class="size-2.5 rounded-full {{ $dot }}" aria-hidden="true"></span><span class="text-ink-700">{{ $name }}</span><span class="ms-auto ps-4 font-semibold tabular-nums text-ink-900">{{ $value }}</span></li>
        @endforeach
    </ul>
</div>
