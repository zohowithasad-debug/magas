@props(['title', 'action' => null, 'href' => null])
<div {{ $attributes->merge(['class' => 'panel border-dashed !border-ink-300 px-6 py-12 text-center']) }}>
    <p class="font-display text-display-sm">{{ $title }}</p>
    @if (trim($slot))<p class="mx-auto mt-2 max-w-prose text-sm text-ink-600">{{ $slot }}</p>@endif
    @if ($action && $href)<x-ui.button :href="$href" class="mt-5">{{ $action }}</x-ui.button>@endif
</div>
