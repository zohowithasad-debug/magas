@props(['page'])
@php $rest = array_slice($page['paras'] ?? [], 1); $hasFaq = ! empty($page['faq']); @endphp
@if ($rest || $hasFaq)
    @if ($rest && ! $hasFaq)
        {{-- Text only: use the full width, flowing into two columns on wide screens, instead of one narrow column. --}}
        <section class="hero-surface mt-14 rounded-panel border border-ink-200 p-6 sm:p-10">
            <h2 class="text-display-md">{{ $page['seo_title'] ?? 'About this page' }}</h2>
            <span class="mt-3 block h-1 w-14 rounded-full bg-brand-500" aria-hidden="true"></span>
            <div class="mt-6 leading-7 text-ink-700 lg:columns-2 lg:gap-12 [&>p]:mb-4 [&>p]:break-inside-avoid">@foreach ($rest as $p)<p>{{ $p }}</p>@endforeach</div>
        </section>
    @else
        <section class="mt-14 grid gap-10 lg:grid-cols-2">
            @if ($rest)
                <div>
                    <h2 class="text-display-md">{{ $page['seo_title'] ?? 'About this page' }}</h2>
                    <div class="mt-4 space-y-4 leading-7 text-ink-700">@foreach ($rest as $p)<p>{{ $p }}</p>@endforeach</div>
                </div>
            @endif
            @if ($hasFaq)
                <div class="{{ $rest ? '' : 'lg:col-span-2' }}"><h2 class="mb-4 text-display-md">FAQ</h2><x-ui.faq :items="$page['faq']" /></div>
            @endif
        </section>
    @endif
@endif
