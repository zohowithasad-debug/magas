@props(['at'])
{{-- "Updated 3d ago": when the listing last changed. The full date is in the tooltip. --}}
<time datetime="{{ $at->toIso8601String() }}" title="Last updated {{ $at->format('j M Y, H:i') }}" {{ $attributes->merge(['class' => 'text-xs text-ink-500']) }}>Updated {{ $at->diffForHumans(['short' => true]) }}</time>
