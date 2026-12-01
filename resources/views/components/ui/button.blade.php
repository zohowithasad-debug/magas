@props(['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button'])
@php
    $class = 'btn btn-'.$variant.($size === 'sm' ? ' btn-sm' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
