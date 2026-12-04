@props(['groups', 'mode' => 'tabs', 'active' => null])
@php
    $names = array_keys($groups);
    $active = $active ?? $names[0];
    $icons = ['Advisory' => 'briefcase', 'Corporate services' => 'store', 'Capital' => 'card', 'Technology' => 'cpu'];
    // A service that has its own page on the site links to it; the rest go straight to the inquiry form.
    $landing = collect($groups)->map(fn ($items) => collect($items)->mapWithKeys(function ($item) {
        $slug = \Illuminate\Support\Str::slug($item);

        return [$item => in_array($slug, config('magas.services'), true) ? url($slug) : ($slug === 'solutions' ? url('solutions') : null)];
    })->all())->all();
    $chip = 'rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors duration-150';
@endphp
{{-- Pick a service and an "Inquire now" button appears; it opens the Business inquiry form on this same page. --}}
<div x-data="{ tab: @js($active), selected: null }">
    @if ($mode === 'tabs')
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Service categories">
            @foreach ($names as $g)
                <button type="button" role="tab" @click="tab = @js($g); selected = null" :aria-selected="tab === @js($g)" class="tab">{{ $g }}</button>
            @endforeach
        </div>
        @foreach ($groups as $g => $items)
            <ul x-show="tab === @js($g)" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="tabpanel" class="mt-6 flex flex-wrap gap-3">
                @foreach ($items as $item)
                    <li><button type="button" @click="selected = { name: @js($item), url: @js($landing[$g][$item]) }" :aria-pressed="selected && selected.name === @js($item)"
                            :class="selected && selected.name === @js($item) ? 'border-brand-500 bg-brand-500 text-white' : 'border-ink-200 bg-white text-ink-800 hover:border-brand-500 hover:text-brand-700'" class="{{ $chip }}">{{ $item }}</button></li>
                @endforeach
            </ul>
        @endforeach
    @else
        <ul class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($groups as $g => $items)
                <li class="panel flex flex-col p-5 text-start">
                    <h3 class="font-display text-display-sm"><a href="{{ url('services-ala-cart?type='.$loop->iteration) }}" class="flex items-center gap-2 text-ink-900 no-underline hover:text-brand-700"><span class="flex size-9 shrink-0 items-center justify-center rounded-panel bg-brand-50 text-brand-600"><x-ui.icon :name="$icons[$g] ?? 'briefcase'" class="size-5" /></span>{{ $g }}</a></h3>
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($items as $item)
                            <li><button type="button" @click="selected = { name: @js($item), url: @js($landing[$g][$item]) }" :aria-pressed="selected && selected.name === @js($item)"
                                    :class="selected && selected.name === @js($item) ? 'border-brand-500 bg-brand-500 text-white' : 'border-ink-200 bg-white text-ink-800 hover:border-brand-500 hover:text-brand-700'" class="{{ $chip }} !px-3 !py-1 !text-xs">{{ $item }}</button></li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif

    <div x-show="selected" x-cloak x-transition:enter="fade-enter" x-transition:enter-start="fade-hidden" x-transition:enter-end="opacity-100" role="status" aria-live="polite"
         class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-panel bg-ink-900 p-4 text-start text-white sm:px-6">
        <p class="font-display text-display-sm text-white"><span class="text-ink-300">Selected:</span> <span x-text="selected && selected.name"></span></p>
        <div class="flex flex-wrap gap-2">
            <a x-show="selected && selected.url" :href="selected && selected.url" class="btn btn-secondary btn-sm !border-white/40 !bg-transparent !text-white hover:!bg-white/10">Learn more</a>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-inquiry', { service: selected.name })">Inquire now</button>
        </div>
    </div>
</div>
