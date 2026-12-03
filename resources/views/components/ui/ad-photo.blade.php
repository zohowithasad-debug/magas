@props(['ad', 'class' => 'size-16 text-xl !rounded-full'])
{{-- A PRO's photo or an SME's artwork. Falls back to the letter badge when the listing has no image. --}}
@if ($url = $ad->imageUrl())
    <img src="{{ $url }}" alt="" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'shrink-0 object-cover '.$class]) }}>
@else
    <x-ui.monogram :name="$ad->title" :class="$class" {{ $attributes }} />
@endif
