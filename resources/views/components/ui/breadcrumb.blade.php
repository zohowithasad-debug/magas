@props(['items'])
{{-- Home / Section, as on every live listing page. The last item is the current page. --}}
<nav aria-label="Breadcrumb" class="mb-4 text-sm text-ink-600">
    <ol class="flex flex-wrap items-center gap-1.5">
        @foreach ($items as [$label, $href])
            <li class="flex items-center gap-1.5">
                @if ($href && ! $loop->last)<a href="{{ $href }}" class="hover:text-ink-900 hover:underline">{{ $label }}</a><x-ui.icon name="chevron-right" class="size-3.5 text-ink-400" />
                @else<span aria-current="page" class="font-medium text-ink-900">{{ $label }}</span>@endif
            </li>
        @endforeach
    </ol>
</nav>
