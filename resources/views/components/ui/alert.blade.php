@props(['tone' => 'success'])
@php
    $tones = [
        'success' => 'border-verified bg-verified-soft text-verified',
        'error' => 'border-brand-600 bg-brand-50 text-brand-800',
        'warning' => 'border-pending bg-pending-soft text-pending',
    ];
@endphp
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'alert-in rounded-control border-s-4 px-4 py-3 text-sm '.$tones[$tone]]) }}>{{ $slot }}</div>
