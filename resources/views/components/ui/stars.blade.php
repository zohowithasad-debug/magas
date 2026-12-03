@props(['ad', 'size' => 'size-3.5'])
@php
    $filled = $ad->filledStars();
    $label = $ad->rating_count > 0
        ? number_format((float) $ad->rating_avg, 1).' out of 5 from '.$ad->rating_count.' '.\Illuminate\Support\Str::plural('rating', $ad->rating_count)
        : 'Not rated yet';
@endphp
{{-- Five stars: filled up to the average rating, rounded to the nearest whole star. Empty stars when nobody has rated yet. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }} title="{{ $label }}">
    <span class="flex" aria-hidden="true">
        @foreach (range(1, 5) as $i)
            <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1" stroke-linejoin="round" class="{{ $size }} {{ $i <= $filled ? 'fill-amber-400 text-amber-400' : 'fill-ink-100 text-ink-300' }}"><path d="M12 2.8l2.8 5.9 6.4.9-4.7 4.5 1.2 6.4L12 17.5l-5.7 3 1.2-6.4L2.8 9.6l6.4-.9z"/></svg>
        @endforeach
    </span>
    <span class="sr-only">{{ $label }}</span>
    @if ($ad->rating_count > 0)<span class="text-xs text-ink-500" aria-hidden="true">{{ number_format((float) $ad->rating_avg, 1) }} ({{ $ad->rating_count }})</span>@endif
</span>
