@props(['name', 'class' => 'size-14 text-lg'])
@php
    // Stand-in for a logo or photo until real images exist. Colour is stable per name.
    $initials = collect(preg_split('/[\s,&]+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $tones = ['bg-brand-100 text-brand-800', 'bg-ink-100 text-ink-800', 'bg-verified-soft text-verified', 'bg-pending-soft text-pending', 'bg-ink-200 text-ink-900'];
    $tone = $tones[crc32($name) % count($tones)];
@endphp
<span aria-hidden="true" {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-panel font-display font-bold '.$tone.' '.$class]) }}>{{ $initials }}</span>
