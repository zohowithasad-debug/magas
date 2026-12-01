@props(['lift' => false, 'href' => null])
@php $class = 'panel block p-5'.($lift ? ' panel-lift' : ''); @endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <div {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</div>
@endif
