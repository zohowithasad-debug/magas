@props(['title', 'dark' => false, 'id' => null])
{{-- Centred section title with a short brand underline, as on the live MAGAS home page. --}}
<div {{ $attributes->merge(['class' => 'text-center', 'data-reveal' => true]) }}>
    <h2 @if ($id) id="{{ $id }}" @endif class="text-display-md {{ $dark ? '!text-white' : '' }}">{{ $title }}</h2>
    <span class="mx-auto mt-3 block h-1 w-14 rounded-full bg-brand-500" aria-hidden="true"></span>
</div>
