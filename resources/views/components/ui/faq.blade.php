@props(['items'])
<div class="panel divide-y divide-ink-100">
    @foreach ($items as $item)
        <details class="group px-5 py-4 transition-colors duration-200 open:bg-brand-50/50">
            <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-display text-lg font-semibold text-ink-900">
                {{ $item['q'] }}
                <svg class="mt-1.5 size-4 shrink-0 transition-transform duration-200 ease-out-strong group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.3 7.3a1 1 0 011.4 0L10 10.6l3.3-3.3a1 1 0 111.4 1.4l-4 4a1 1 0 01-1.4 0l-4-4a1 1 0 010-1.4z" clip-rule="evenodd"/></svg>
            </summary>
            <p class="mt-3 max-w-prose leading-7 text-ink-700">{{ $item['a'] }}</p>
        </details>
    @endforeach
</div>
