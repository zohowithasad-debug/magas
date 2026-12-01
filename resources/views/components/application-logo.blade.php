@props(['variant' => 'color'])
{{-- The MAGAS Service Media logo. 'white' is the version for dark backgrounds. Size it with a height class, e.g. h-10. --}}
@php [$file, $w, $h] = $variant === 'white' ? ['magas-logo-white.png', 3280, 957] : ['magas-logo.png', 837, 298]; @endphp
<img src="{{ asset('images/'.$file) }}" width="{{ $w }}" height="{{ $h }}" alt="MAGAS Service Media" {{ $attributes->merge(['class' => 'h-10 w-auto']) }}>
